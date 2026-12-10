<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;

beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => [
            'base_url' => 'https://api.xendit.test',
            // Tanpa secret key order tetap dibuat, tanpa memanggil Xendit.
            'secret_key' => '',
            'callback_token' => 'token-callback',
            'timeout' => 10,
        ],
    ]);
    Http::fake();
});

afterEach(fn () => Carbon::setTestNow());

describe('order history page (FR-13)', function () {
    it('lists only the buyer\'s own orders, newest first', function () {
        [$customer, $first] = checkoutOneGamis();
        $this->travel(5)->minutes();
        [, $address] = buyerWithAddress($customer);
        addToCart($customer, sellableVariant(), 1);
        $second = checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'], 'kunci-checkout-0002')
            ->assertCreated()->json('data.ulid');
        checkoutOneGamis(Customer::factory()->create());

        $this->actingAs($customer, 'web')->get('/account/orders')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Order/Account/Index')
            ->has('orders.data', 2)
            ->where('orders.data.0.ulid', $second)
            ->where('orders.data.1.ulid', $first->ulid)
            ->where('orders.data.1.number', $first->order_number)
            ->where('orders.data.1.status_label', 'Menunggu pembayaran')
            ->where('orders.data.1.grand_total', 162_000));
    });

    it('sends a guest to login', function () {
        $this->get('/account/orders')->assertRedirect('/login');
    });
});

describe('order detail page', function () {
    it('shows the order with items, address, totals and the pay option', function () {
        [$customer, $order] = checkoutOneGamis();

        $this->actingAs($customer, 'web')->get("/account/orders/{$order->ulid}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Order/Account/Show')
            ->where('order.number', $order->order_number)
            ->where('order.status', 'pending_payment')
            ->where('order.grand_total', 162_000)
            ->where('order.shipping_cost', 12_000)
            ->where('order.shipping_address.recipient_name', 'Siti Aminah')
            ->where('order.items.0.qty', 1)
            ->where('order.can_pay', true)
            ->where('order.can_cancel', true));
    });

    it('stops offering payment once the deadline has passed', function () {
        [$customer, $order] = checkoutOneGamis();
        $this->travel(61)->minutes();

        $this->actingAs($customer, 'web')->get("/account/orders/{$order->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('order.can_pay', false));
    });

    it('answers 404 for another buyer\'s order (AC-08)', function () {
        [, $order] = checkoutOneGamis();

        $this->actingAs(Customer::factory()->create(), 'web')->get("/account/orders/{$order->ulid}")->assertNotFound();
    });
});
