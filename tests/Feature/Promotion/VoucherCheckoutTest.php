<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Promotion\Domain\Contracts\Exceptions\VoucherRejected;
use Modules\Promotion\Domain\Contracts\VoucherLine;
use Modules\Promotion\Domain\Contracts\Vouchers;
use Modules\Promotion\Infrastructure\Models\VoucherRedemption;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

/** Pembeli dengan satu gamis Rp150.000 di keranjang: [pembeli, body checkout]. */
function buyerReady(?Customer $customer = null, int $qty = 1): array
{
    [$customer, $address] = buyerWithAddress($customer);
    addToCart($customer, sellableVariant(price: 150_000), $qty);

    return [$customer, ['address_id' => $address->id, 'shipping_service' => 'REG']];
}

/** Satu order dengan voucher; kunci idempotensi unik per pemanggilan. */
function orderWithVoucher(?Customer $customer = null, string $code = 'HEMAT20'): Order
{
    static $n = 0;
    [$customer, $body] = buyerReady($customer);
    $ulid = checkout($customer, [...$body, 'voucher_code' => $code], 'kunci-voucher-'.str_pad((string) ++$n, 4, '0', STR_PAD_LEFT))
        ->assertCreated()->json('data.ulid');

    return Order::where('ulid', $ulid)->sole();
}

describe('checking a voucher on the checkout page (FR-14)', function () {
    it('answers with the discount for the current cart', function () {
        voucher();
        [$customer] = buyerReady();

        tryVoucher($customer, ' hemat20 ')
            ->assertOk()
            ->assertExactJson(['data' => ['code' => 'HEMAT20', 'discount_total' => 20_000]]);
    });

    it('explains why a voucher cannot be used (422)', function (array $attributes, string $message) {
        voucher($attributes);
        [$customer] = buyerReady();

        tryVoucher($customer)->assertStatus(422)->assertJsonPath('errors.voucher_code.0', $message);
        expect(tryVoucher($customer)->json('code'))->toStartWith('VOUCHER_');
    })->with([
        'other code' => [['code' => 'LAIN'], 'Kode voucher tidak ditemukan.'],
        'turned off' => [['is_active' => false], 'Kode voucher tidak ditemukan.'],
        'deleted' => [['deleted_at' => '2026-12-01 00:00:00'], 'Kode voucher tidak ditemukan.'],
        'not started' => [['starts_at' => '2026-12-10 03:00:01'], 'Voucher ini belum berlaku.'],
        'ended' => [['ends_at' => '2026-12-10 03:00:00'], 'Voucher ini sudah berakhir.'],
        'quota used up' => [['quota' => 1, 'used_count' => 1], 'Kuota voucher ini sudah habis.'],
        'below the minimum' => [['min_subtotal' => 150_001], 'Belanja minimal Rp150.001 untuk memakai voucher ini.'],
    ]);

    it('accepts a voucher right at its limits', function () {
        voucher(['starts_at' => '2026-12-10 03:00:00', 'ends_at' => '2026-12-10 03:00:01', 'min_subtotal' => 150_000, 'quota' => 1]);
        [$customer] = buyerReady();

        tryVoucher($customer)->assertOk();
    });

    it('requires login and a code, and slows down guessing (T5)', function () {
        $this->postJson('/api/v1/checkout/voucher', ['voucher_code' => 'HEMAT20'])->assertUnauthorized();

        [$customer] = buyerReady();
        tryVoucher($customer, '')->assertStatus(422)->assertJsonPath('errors.voucher_code.0', 'Isi kode voucher.');
        foreach (range(1, 19) as $n) {
            tryVoucher($customer, "TEBAK{$n}")->assertStatus(422);
        }
        tryVoucher($customer, 'TEBAK20')->assertStatus(429);
    });
});

describe('ordering with a voucher (FR-14)', function () {
    it('takes the server-side discount off the total, keeps a snapshot and counts the use', function () {
        $voucher = voucher(['type' => 'percent', 'value' => 10, 'quota' => 5]);
        [$customer, $body] = buyerReady();

        $ulid = checkout($customer, [...$body, 'voucher_code' => 'hemat20', 'discount_total' => 150_000, 'expected_total' => 147_000])
            ->assertCreated()
            ->assertJsonPath('data.discount_total', 15_000)
            ->assertJsonPath('data.grand_total', 147_000)
            ->json('data.ulid');

        $order = Order::where('ulid', $ulid)->sole();
        expect($order->only(['voucher_id', 'voucher_code', 'subtotal', 'discount_total', 'grand_total']))
            ->toBe(['voucher_id' => $voucher->id, 'voucher_code' => 'HEMAT20', 'subtotal' => 150_000, 'discount_total' => 15_000, 'grand_total' => 147_000])
            ->and($voucher->refresh()->used_count)->toBe(1)
            ->and(VoucherRedemption::sole()->only(['voucher_id', 'customer_id', 'order_id', 'discount_amount', 'status']))
            ->toBe(['voucher_id' => $voucher->id, 'customer_id' => $customer->id, 'order_id' => $order->id, 'discount_amount' => 15_000, 'status' => 'used']);
    });

    it('bills Xendit the discounted total with the discount listed', function () {
        config(['services.xendit.secret_key' => 'xnd_development_test']);
        fakeXenditInvoice();
        voucher();
        orderWithVoucher();

        Http::assertSent(fn (Request $request) => $request->url() === XENDIT_INVOICES
            && $request['amount'] === 142_000
            && in_array(['type' => 'Diskon', 'value' => -20_000], $request['fees'], true));
    });

    it('does not place the order when the voucher is refused', function () {
        $voucher = voucher(['quota' => 1, 'used_count' => 1]);
        [$customer, $body] = buyerReady();

        checkout($customer, [...$body, 'voucher_code' => 'HEMAT20'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VOUCHER_QUOTA_EXHAUSTED')
            ->assertJsonPath('errors.voucher_code.0', 'Kuota voucher ini sudah habis.');

        expect(Order::count())->toBe(0)
            ->and($voucher->refresh()->used_count)->toBe(1)
            ->and(InventoryStock::sum('reserved'))->toEqual(0);
    });

    it('treats a different voucher under the same Idempotency-Key as a conflict', function () {
        voucher();
        [$customer, $body] = buyerReady();

        checkout($customer, $body)->assertCreated();
        checkout($customer, [...$body, 'voucher_code' => 'HEMAT20'])->assertStatus(409);
    });

    it('counts one use when the same checkout is sent twice', function () {
        $voucher = voucher();
        [$customer, $body] = buyerReady();

        checkout($customer, [...$body, 'voucher_code' => 'HEMAT20'])->assertCreated();
        checkout($customer, [...$body, 'voucher_code' => 'HEMAT20'])->assertCreated()->assertHeader('Idempotent-Replayed');

        expect($voucher->refresh()->used_count)->toBe(1);
    });

    it('asks to check the total again when the discount changed meanwhile', function () {
        $voucher = voucher();
        [$customer, $body] = buyerReady();
        $voucher->update(['value' => 5_000]);

        checkout($customer, [...$body, 'voucher_code' => 'HEMAT20', 'expected_total' => 142_000])
            ->assertStatus(409)->assertJsonPath('code', 'TOTAL_CHANGED');
        expect($voucher->refresh()->used_count)->toBe(0);
    });
});

describe('limits hold under pressure (T5)', function () {
    it('stops at the per-customer limit, but other customers may still use it', function () {
        $voucher = voucher(['per_customer_limit' => 1]);
        $siti = Customer::factory()->create();
        orderWithVoucher($siti);

        [$siti, $body] = buyerReady($siti);
        checkout($siti, [...$body, 'voucher_code' => 'HEMAT20'], 'kunci-kedua-siti')
            ->assertStatus(422)
            ->assertJsonPath('errors.voucher_code.0', 'Anda sudah memakai voucher ini sampai batasnya.');

        orderWithVoucher();
        expect($voucher->refresh()->used_count)->toBe(2);
    });

    it('rechecks quota and customer limit at the moment of use, not only when the code is checked', function (array $limit, string $error) {
        $voucher = voucher($limit);
        $siti = Customer::factory()->create();
        [$first, $second] = [checkoutOneGamis($siti)[1], checkoutOneGamis(Customer::factory()->create())[1]];
        $lines = [new VoucherLine(1, Money::of(150_000))];
        $vouchers = app(Vouchers::class);

        // Dua checkout bersamaan sama-sama lolos pengecekan awal.
        $a = $vouchers->discountFor('HEMAT20', $siti->id, $lines);
        $b = $vouchers->discountFor('HEMAT20', $siti->id, $lines);
        $vouchers->redeem($a, $siti->id, $first->id);

        expect(fn () => $vouchers->redeem($b, $siti->id, $second->id))->toThrow(VoucherRejected::class, $error);
        expect($voucher->refresh()->used_count)->toBe(1)->and(VoucherRedemption::count())->toBe(1);
    })->with([
        'quota' => [['quota' => 1], 'Kuota voucher ini sudah habis.'],
        'customer limit' => [['per_customer_limit' => 1], 'Anda sudah memakai voucher ini sampai batasnya.'],
    ]);

    it('refuses a use when the voucher was switched off after the check', function () {
        $voucher = voucher();
        [$siti, $order] = checkoutOneGamis();
        $discount = app(Vouchers::class)->discountFor('HEMAT20', $siti->id, [new VoucherLine(1, Money::of(150_000))]);
        $voucher->update(['is_active' => false]);

        expect(fn () => app(Vouchers::class)->redeem($discount, $siti->id, $order->id))->toThrow(VoucherRejected::class);
        expect(VoucherRedemption::count())->toBe(0);
    });

    it('cannot go over the quota even by writing to the table directly', function () {
        $voucher = voucher(['quota' => 1]);

        DB::table('vouchers')->where('id', $voucher->id)->update(['used_count' => 2]);
    })->throws(QueryException::class, 'vouchers_quota_check');
});

describe('giving the use back', function () {
    it('returns the use when the order expires or is cancelled before payment', function (OrderStatus $to) {
        $voucher = voucher(['quota' => 1, 'per_customer_limit' => 1]);
        $siti = Customer::factory()->create();
        $order = orderWithVoucher($siti);

        app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, $to, 'system', null);

        expect($voucher->refresh()->used_count)->toBe(0)
            ->and(VoucherRedemption::sole()->status)->toBe('released')
            // Order lama tetap mencatat potongan yang pernah diberikan.
            ->and($order->refresh()->discount_total)->toBe(20_000);
        orderWithVoucher($siti);
        expect($voucher->refresh()->used_count)->toBe(1);
    })->with([OrderStatus::Expired, OrderStatus::Cancelled]);

    it('keeps the use once the order is paid', function () {
        $voucher = voucher();
        $order = orderWithVoucher();

        app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);

        expect($voucher->refresh()->used_count)->toBe(1);
    });

    it('leaves orders without a voucher alone', function () {
        $voucher = voucher(['used_count' => 3]);
        [, $order] = checkoutOneGamis();

        app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Cancelled, 'customer', null);

        expect($voucher->refresh()->used_count)->toBe(3);
    });
});

describe('who and what a voucher is for', function () {
    it('is not for resellers unless the voucher says so (FSD §12)', function () {
        $voucher = voucher();
        [$reseller] = buyerReady(Customer::factory()->reseller()->create());

        tryVoucher($reseller)->assertStatus(422)->assertJsonPath('errors.voucher_code.0', 'Voucher ini tidak berlaku untuk akun reseller.');

        $voucher->update(['for_resellers' => true]);
        tryVoucher($reseller)->assertOk();
    });

    it('only discounts goods from the chosen categories, subcategories included (FSD §3)', function () {
        $muslim = Category::factory()->create();
        $mukena = Category::factory()->create(['parent_id' => $muslim->id]);
        $tas = Category::factory()->create();
        voucher(['type' => 'percent', 'value' => 50, 'min_subtotal' => 100_000])->syncCategories([$muslim->id]);
        [$customer] = buyerWithAddress();
        addToCart($customer, sellableVariant(price: 300_000, product: ['category_id' => $tas->id]), 1);

        tryVoucher($customer)->assertStatus(422)->assertJsonPath('errors.voucher_code.0', 'Voucher ini tidak berlaku untuk barang di keranjang Anda.');

        addToCart($customer, sellableVariant(price: 60_000, product: ['category_id' => $mukena->id]), 1);
        tryVoucher($customer)->assertStatus(422)->assertJsonPath('errors.voucher_code.0', 'Belanja minimal Rp100.000 untuk barang yang didukung voucher ini.');

        addToCart($customer, sellableVariant(price: 40_000, product: ['category_id' => $muslim->id]), 1);
        tryVoucher($customer)->assertOk()->assertJsonPath('data.discount_total', 50_000);
    });

    it('skips products without a category when the voucher is limited', function () {
        voucher()->syncCategories([Category::factory()->create()->id]);
        [$customer] = buyerReady();
        Product::query()->update(['category_id' => null]);

        tryVoucher($customer)->assertStatus(422);
    });
});

it('shows the voucher on the order pages', function () {
    voucher();
    $customer = Customer::factory()->create();
    $order = orderWithVoucher($customer);

    $this->actingAs($customer, 'web')->get("/account/orders/{$order->ulid}")
        ->assertInertia(fn ($page) => $page->where('order.voucher_code', 'HEMAT20')->where('order.discount_total', 20_000));
});
