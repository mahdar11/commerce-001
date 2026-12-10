<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Contracts\QuoteRequest;
use Modules\Shipping\Domain\Contracts\ShippingProvider;
use Modules\Shipping\Domain\Contracts\ShippingQuote;
use Modules\Shipping\Infrastructure\Couriers\FlatRateProvider;
use Modules\Shipping\Infrastructure\Couriers\JneProvider;
use Tests\TestCase;

uses(TestCase::class);

const JNE_PRICEDEV = 'https://jne.test/tracing/api/pricedev';

beforeEach(function () {
    Sleep::fake();
    config([
        'shipping.driver' => 'jne',
        'services.jne' => [
            'base_url' => 'https://jne.test',
            'username' => 'TOKOFASHION',
            'api_key' => 'kunci-rahasia',
            'origin_code' => 'BDO10000',
            'timeout' => 5,
        ],
    ]);
});

function jneFixture(string $name): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__)."/Fixtures/jne/{$name}.json"), true);
}

function jneQuote(int $weightG = 1200, string $destination = 'CGK10101'): array
{
    return app(ShippingProvider::class)->quote(new QuoteRequest($destination, $weightG));
}

describe('tariff (pricedev)', function () {
    it('asks JNE for the tariff by origin, destination and weight rounded up to whole kg (AC-07)', function () {
        Http::fake([JNE_PRICEDEV => Http::response(jneFixture('pricedev'))]);

        jneQuote(1200);

        Http::assertSent(fn (Request $request) => $request->url() === JNE_PRICEDEV
            && $request->method() === 'POST'
            && $request->isForm()
            && $request['username'] === 'TOKOFASHION'
            && $request['api_key'] === 'kunci-rahasia'
            && $request['from'] === 'BDO10000'
            && $request['thru'] === 'CGK10101'
            && (string) $request['weight'] === '2');
    });

    it('charges at least 1 kg', function (int $grams, int $kg) {
        expect((new QuoteRequest('CGK10101', $grams))->billableKg())->toBe($kg);
    })->with([
        'empty' => [0, 1],
        'light' => [300, 1],
        'exactly 1 kg' => [1000, 1],
        'just over' => [1001, 2],
        'heavy' => [4500, 5],
    ]);

    it('offers only whitelisted services, cheapest first, as integer rupiah', function () {
        Http::fake([JNE_PRICEDEV => Http::response(jneFixture('pricedev'))]);

        $quotes = jneQuote();

        expect(array_map(fn (ShippingQuote $q) => [$q->service, $q->cost->amount, $q->etdFrom, $q->etdTo], $quotes))->toBe([
            ['OKE', 18_000, 2, 3],
            ['REG', 22_000, 1, 2],
            ['YES', 36_000, 1, 1],
        ])
            ->and($quotes[1]->name)->toBe('JNE Reguler');
    });

    it('hides services without a usable price', function () {
        Http::fake([JNE_PRICEDEV => Http::response(['price' => [
            ['service_display' => 'REG', 'price' => '0', 'etd_from' => '1', 'etd_thru' => '2'],
            ['service_display' => 'YES', 'price' => 'abc', 'etd_from' => '1', 'etd_thru' => '1'],
            ['service_display' => 'OKE', 'price' => '18000', 'etd_from' => '', 'etd_thru' => null],
        ]])]);

        $quotes = jneQuote();

        expect($quotes)->toHaveCount(1)
            ->and($quotes[0]->service)->toBe('OKE')
            ->and($quotes[0]->etdFrom)->toBeNull()
            ->and($quotes[0]->etdTo)->toBeNull();
    });

    it('returns no services when JNE has no tariff to the destination', function () {
        Http::fake([JNE_PRICEDEV => Http::response(jneFixture('pricedev-not-found'))]);

        expect(jneQuote())->toBe([]);
    });
});

describe('cache', function () {
    it('caches the tariff for 12 hours per origin, destination and kg (AC-07)', function () {
        Http::fake([JNE_PRICEDEV => Http::response(jneFixture('pricedev'))]);

        jneQuote(1200);
        jneQuote(1900);
        Http::assertSentCount(1);
        expect(Cache::has('jne:tariff:BDO10000:CGK10101:2'))->toBeTrue();

        jneQuote(2100);
        jneQuote(1200, 'BDO10013');
        Http::assertSentCount(3);

        $this->travel(12)->hours();
        $this->travel(1)->minutes();
        jneQuote(1200);
        Http::assertSentCount(4);
    });

    it('does not cache a missing tariff', function () {
        Http::fakeSequence(JNE_PRICEDEV)
            ->push(jneFixture('pricedev-not-found'))
            ->push(jneFixture('pricedev'));

        expect(jneQuote())->toBe([])
            ->and(jneQuote())->toHaveCount(3);
    });

    it('serves a cached tariff while JNE is down', function () {
        Http::fakeSequence(JNE_PRICEDEV)
            ->push(jneFixture('pricedev'))
            ->whenEmpty(Http::response('Bad Gateway', 502));

        jneQuote();

        expect(jneQuote())->toHaveCount(3);
    });
});

describe('failures', function () {
    it('retries twice with 200 and 500 ms pauses, then gives up (FSD §6)', function () {
        Http::fake([JNE_PRICEDEV => Http::response('Bad Gateway', 502)]);
        Log::spy();

        expect(fn () => jneQuote())->toThrow(ShippingUnavailable::class, 'Ongkir belum bisa dihitung, coba lagi.');

        Http::assertSentCount(3);
        Sleep::assertSequence([Sleep::usleep(200_000), Sleep::usleep(500_000)]);
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $message === 'JNE pricedev gagal'
            && ! str_contains(json_encode($context), 'kunci-rahasia'));
    });

    it('recovers when a retry succeeds', function () {
        Http::fakeSequence(JNE_PRICEDEV)
            ->push('Bad Gateway', 502)
            ->push(jneFixture('pricedev'));

        expect(jneQuote())->toHaveCount(3);
        Http::assertSentCount(2);
    });

    it('fails on a timeout or an unreadable answer', function (Closure $response) {
        Http::fake([JNE_PRICEDEV => $response]);

        expect(fn () => jneQuote())->toThrow(ShippingUnavailable::class);
    })->with([
        'timeout' => [fn () => Http::failedConnection()],
        'html page' => [fn () => Http::response('<html>Maintenance</html>', 200)],
        'unauthorized' => [fn () => Http::response(['error' => 'Invalid credentials'], 401)],
    ]);

    it('does not retry a client error', function () {
        Http::fake([JNE_PRICEDEV => Http::response(['error' => 'Invalid credentials'], 401)]);

        expect(fn () => jneQuote())->toThrow(ShippingUnavailable::class);
        Http::assertSentCount(1);
    });

    it('fails without calling JNE when the credentials are not set', function (string $key) {
        config(["services.jne.{$key}" => '']);
        Http::fake();

        expect(fn () => jneQuote())->toThrow(ShippingUnavailable::class);
        Http::assertNothingSent();
    })->with(['base_url', 'username', 'api_key', 'origin_code']);
});

describe('driver', function () {
    it('uses JNE by default', function () {
        expect(app(ShippingProvider::class))->toBeInstanceOf(JneProvider::class);
    });

    it('offers a flat rate for local development without calling JNE', function () {
        config(['shipping.driver' => 'flat']);
        Http::fake();

        $quotes = jneQuote(1200);

        expect(app(ShippingProvider::class))->toBeInstanceOf(FlatRateProvider::class)
            ->and(array_map(fn (ShippingQuote $q) => [$q->service, $q->cost->amount], $quotes))->toBe([
                ['OKE', 18_000],
                ['REG', 24_000],
                ['YES', 40_000],
            ]);
        Http::assertNothingSent();
    });

    it('refuses the flat rate in production, where guessed shipping costs are not allowed (FSD §6)', function () {
        config(['shipping.driver' => 'flat']);
        app()->detectEnvironment(fn () => 'production');

        expect(fn () => app(ShippingProvider::class))->toThrow(LogicException::class, 'SHIPPING_DRIVER=flat');
    });

    it('refuses an unknown driver', function () {
        config(['shipping.driver' => 'pos']);

        expect(fn () => app(ShippingProvider::class))->toThrow(LogicException::class, 'SHIPPING_DRIVER');
    });
});
