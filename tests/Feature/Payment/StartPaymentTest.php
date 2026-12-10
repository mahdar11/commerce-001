<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Payment\Infrastructure\Models\Payment;

const XENDIT_INVOICES = 'https://api.xendit.test/v2/invoices';

beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => [
            'base_url' => 'https://api.xendit.test',
            'secret_key' => 'xnd_development_rahasia',
            'callback_token' => 'token-callback',
            'timeout' => 10,
        ],
    ]);
});

afterEach(fn () => Carbon::setTestNow());

function xenditInvoiceJson(): array
{
    return json_decode((string) file_get_contents(base_path('Modules/Payment/Tests/Fixtures/xendit/invoice-pending.json')), true);
}

/** Xendit sempat gagal (503), lalu pulih dan membalas invoice PENDING. */
function fakeXenditDownThenUp(): void
{
    Http::fakeSequence(XENDIT_INVOICES)
        ->push(['error_code' => 'SERVER_ERROR'], 503)
        ->push(xenditInvoiceJson());
}

/** Xendit membalas invoice PENDING; external_id dan amount mengikuti request. */
function fakeXenditInvoice(string $id = '6761f0a8c2b9a1d4e8f0a001'): void
{
    Http::fake([XENDIT_INVOICES => function (Request $request) use ($id) {
        $invoice = xenditInvoiceJson();

        return Http::response([
            ...$invoice,
            'id' => $id,
            'external_id' => $request['external_id'],
            'amount' => $request['amount'],
            'invoice_url' => "https://checkout-staging.xendit.co/web/{$id}",
        ]);
    }]);
}

/** Pembeli dengan satu gamis Rp150.000 di keranjang; ongkir REG flat Rp12.000. */
function checkoutOneGamis(?Customer $customer = null): array
{
    [$customer, $address] = buyerWithAddress($customer ?? Customer::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test']));
    addToCart($customer, sellableVariant(price: 150_000), 1);

    $response = checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])->assertCreated();

    return [$customer, Order::where('ulid', $response->json('data.ulid'))->sole(), $response];
}

describe('invoice at checkout (FSD §5)', function () {
    it('creates a Xendit invoice for the grand total and returns its payment link', function () {
        fakeXenditInvoice();

        [$customer, $order, $response] = checkoutOneGamis();

        $response->assertJsonPath('data.payment_url', 'https://checkout-staging.xendit.co/web/6761f0a8c2b9a1d4e8f0a001')
            ->assertJsonPath('data.payment_error', null);

        Http::assertSent(fn (Request $request) => $request->url() === XENDIT_INVOICES
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('xnd_development_rahasia:'))
            && $request['external_id'] === $order->order_number
            && $request['amount'] === 162_000
            && $request['currency'] === 'IDR'
            && $request['invoice_duration'] === 3600
            && $request['payer_email'] === 'siti@example.test'
            && $request['customer'] === ['given_names' => 'Siti Aminah', 'email' => 'siti@example.test']
            && $request['description'] === "Pembayaran pesanan {$order->order_number}"
            && $request['items'][0]['quantity'] === 1
            && $request['items'][0]['price'] === 150_000
            && $request['fees'] === [['type' => 'Ongkos kirim', 'value' => 12_000]]
            && str_ends_with($request['success_redirect_url'], "/account/orders/{$order->ulid}")
            && str_ends_with($request['failure_redirect_url'], "/account/orders/{$order->ulid}"));

        expect(Payment::sole())
            ->order_id->toBe($order->id)
            ->provider->toBe('xendit')
            ->external_id->toBe('6761f0a8c2b9a1d4e8f0a001')
            ->invoice_url->toBe('https://checkout-staging.xendit.co/web/6761f0a8c2b9a1d4e8f0a001')
            ->amount->toBe(162_000)
            ->status->toBe('pending')
            ->and(Payment::sole()->expires_at->toIso8601String())->toBe('2026-12-10T04:00:00+00:00');
    });

    it('keeps the order when Xendit is down and lets the buyer get the link later', function () {
        fakeXenditDownThenUp();
        Log::spy();

        [$customer, $order, $response] = checkoutOneGamis();

        $response->assertJsonPath('data.payment_url', null)
            ->assertJsonPath('data.payment_error', 'Link pembayaran belum bisa dibuat. Coba lagi dari halaman pesanan.');
        expect(Payment::count())->toBe(0)
            ->and($order->status)->toBe(OrderStatus::PendingPayment);
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $message === 'Xendit create invoice gagal'
            && ! str_contains(json_encode($context), 'xnd_development_rahasia'));

        $this->actingAs($customer, 'web')->postJson("/api/v1/orders/{$order->ulid}/payment")
            ->assertOk()
            ->assertJsonPath('data.payment_url', 'https://checkout-staging.xendit.co/web/6761f0a8c2b9a1d4e8f0a001')
            ->assertJsonPath('data.expires_at', '2026-12-10T04:00:00+00:00');
    });

    it('does not call Xendit when the secret key is not set', function () {
        config(['services.xendit.secret_key' => '']);
        Http::fake();

        [, , $response] = checkoutOneGamis();

        $response->assertJsonPath('data.payment_url', null);
        Http::assertNothingSent();
    });
});

describe('payment link for an order', function () {
    it('reuses the active invoice instead of creating another', function () {
        fakeXenditInvoice();
        [$customer, $order] = checkoutOneGamis();

        $this->travel(30)->minutes();
        $this->actingAs($customer, 'web')->postJson("/api/v1/orders/{$order->ulid}/payment")
            ->assertOk()
            ->assertJsonPath('data.payment_url', 'https://checkout-staging.xendit.co/web/6761f0a8c2b9a1d4e8f0a001');

        Http::assertSentCount(1);
        expect(Payment::count())->toBe(1);
    });

    it('asks for the remaining time only, so the invoice never outlives the order', function () {
        fakeXenditDownThenUp();
        [$customer, $order] = checkoutOneGamis();

        $this->travel(45)->minutes();
        $this->actingAs($customer, 'web')->postJson("/api/v1/orders/{$order->ulid}/payment")->assertOk();

        Http::assertSent(fn (Request $request) => $request->url() === XENDIT_INVOICES && $request['invoice_duration'] === 900);
    });

    it('refuses an order that no longer waits for payment (409)', function (Closure $change, string $message) {
        fakeXenditInvoice();
        [$customer, $order] = checkoutOneGamis();
        $change($order);

        $this->actingAs($customer, 'web')->postJson("/api/v1/orders/{$order->ulid}/payment")
            ->assertConflict()
            ->assertJsonPath('code', 'PAYMENT_NOT_ALLOWED')
            ->assertJsonPath('message', $message);
    })->with([
        'cancelled' => [fn (Order $o) => app(OrderStateMachine::class)->transition($o->id, OrderStatus::PendingPayment, OrderStatus::Cancelled, 'customer', $o->customer_id, 'x'), 'Pesanan ini tidak menunggu pembayaran.'],
        'paid' => [fn (Order $o) => app(OrderStateMachine::class)->transition($o->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null), 'Pesanan ini tidak menunggu pembayaran.'],
        'time is up' => [fn (Order $o) => test()->travel(61)->minutes(), 'Batas waktu pembayaran sudah lewat.'],
    ]);

    it('answers 404 for someone else\'s order (AC-08)', function () {
        fakeXenditInvoice();
        [, $order] = checkoutOneGamis();

        $this->actingAs(Customer::factory()->create(), 'web')->postJson("/api/v1/orders/{$order->ulid}/payment")->assertNotFound();
        Http::assertSentCount(1);
    });
});

it('lets the database keep one pending payment per order and known statuses', function () {
    fakeXenditInvoice();
    [, $order] = checkoutOneGamis();
    $row = ['order_id' => $order->id, 'provider' => 'xendit', 'external_id' => 'lain', 'invoice_url' => 'https://x.test', 'amount' => 1, 'expires_at' => now(), 'created_at' => now(), 'updated_at' => now()];
    $attempt = fn (Closure $insert) => fn () => DB::transaction($insert);

    expect($attempt(fn () => DB::table('payments')->insert([...$row, 'status' => 'pending'])))
        ->toThrow(QueryException::class, 'payments_one_pending_per_order')
        ->and($attempt(fn () => DB::table('payments')->insert([...$row, 'status' => 'refunded'])))
        ->toThrow(QueryException::class, 'payments_status_check')
        ->and($attempt(fn () => DB::table('payments')->insert([...$row, 'status' => 'expired', 'external_id' => '6761f0a8c2b9a1d4e8f0a001'])))
        ->toThrow(QueryException::class, 'payments_provider_external_id_unique');
});
