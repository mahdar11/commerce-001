<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Inventory\Domain\Contracts\ReservesStock;
use Modules\Inventory\Domain\Contracts\StockLine;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Contracts\NewOrder;
use Modules\Order\Domain\Contracts\NewOrderLine;
use Modules\Order\Domain\Contracts\PlacedOrder;
use Modules\Order\Domain\Contracts\PlacesOrders;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Events\OrderCancelled;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\SharedKernel\Domain\ValueObjects\Money;

afterEach(fn () => Carbon::setTestNow());

function orderLine(ProductVariant $variant, int $qty = 1, int $price = 150_000, string $group = 'retail'): NewOrderLine
{
    return new NewOrderLine($variant->id, 'Gamis Katun', 'Hitam / L', $variant->sku, Money::of($price), $group, $qty, 500);
}

/** @param list<NewOrderLine>|null $lines */
function placeOrder(Customer $customer, ?array $lines = null, int $shipping = 22_000, int $discount = 0): PlacedOrder
{
    return app(PlacesOrders::class)->place(new NewOrder(
        customerId: $customer->id,
        lines: $lines ?? [orderLine(sellableVariant(), 2)],
        shippingCost: Money::of($shipping),
        discountTotal: Money::of($discount),
        insuranceCost: Money::of(0),
        shippingAddress: ['recipient_name' => 'Siti', 'phone' => '081234567890', 'address_line' => 'Jl. Merdeka No. 1', 'district' => 'Cicendo, Kota Bandung, Jawa Barat', 'postal_code' => '40171'],
        notes: 'Tolong dibungkus rapi',
        paymentExpiresAt: Carbon::now()->addHour(),
    ));
}

describe('placing an order', function () {
    it('stores a pending order with snapshot lines and server-computed totals (FSD §3)', function () {
        Carbon::setTestNow('2026-12-10 18:30:00'); // 01:30 WIB tanggal 11
        $customer = Customer::factory()->create();
        [$gamis, $mukena] = [sellableVariant(), sellableVariant()];

        $placed = placeOrder($customer, [orderLine($gamis, 2, 150_000), orderLine($mukena, 1, 120_000, 'reseller')], shipping: 22_000, discount: 20_000);

        expect($placed->number)->toMatch('#^INV/20261211/[A-Z0-9]{6}$#')
            ->and($placed->grandTotal->amount)->toBe(422_000)
            ->and(strlen($placed->ulid))->toBe(26);

        $order = Order::with('items')->findOrFail($placed->id);
        expect($order)
            ->status->toBe(OrderStatus::PendingPayment)
            ->customer_id->toBe($customer->id)
            ->subtotal->toBe(420_000)
            ->discount_total->toBe(20_000)
            ->shipping_cost->toBe(22_000)
            ->grand_total->toBe(422_000)
            ->total_weight_g->toBe(1500)
            ->shipping_address->toMatchArray(['recipient_name' => 'Siti', 'postal_code' => '40171'])
            ->notes->toBe('Tolong dibungkus rapi')
            ->and($order->items->map->only(['variant_id', 'unit_price', 'qty', 'line_total', 'price_group'])->all())->toBe([
                ['variant_id' => $gamis->id, 'unit_price' => 150_000, 'qty' => 2, 'line_total' => 300_000, 'price_group' => 'retail'],
                ['variant_id' => $mukena->id, 'unit_price' => 120_000, 'qty' => 1, 'line_total' => 120_000, 'price_group' => 'reseller'],
            ]);

        expect(OrderStatusHistory::where('order_id', $order->id)->sole())
            ->from_status->toBeNull()
            ->to_status->toBe('pending_payment')
            ->actor_type->toBe('customer')
            ->actor_id->toBe($customer->id);
    });

    it('refuses an order that does not add up', function (Closure $order) {
        expect($order)->toThrow(InvalidArgumentException::class);
        expect(Order::count())->toBe(0);
    })->with([
        'no lines' => [fn () => placeOrder(Customer::factory()->create(), [])],
        'discount above subtotal' => [fn () => placeOrder(Customer::factory()->create(), [orderLine(sellableVariant(), 1, 50_000)], discount: 60_000)],
        'same variant twice' => [fn () => placeOrder(Customer::factory()->create(), [orderLine($v = sellableVariant()), orderLine($v)])],
    ]);

    it('lets the database guard totals, quantities and statuses', function () {
        $placed = placeOrder(Customer::factory()->create());
        $attempt = fn (Closure $write) => fn () => DB::transaction($write);

        expect($attempt(fn () => DB::table('orders')->where('id', $placed->id)->update(['grand_total' => 1])))
            ->toThrow(QueryException::class, 'orders_total_consistent')
            ->and($attempt(fn () => DB::table('orders')->where('id', $placed->id)->update(['status' => 'lost'])))
            ->toThrow(QueryException::class, 'orders_status_check')
            ->and($attempt(fn () => DB::table('order_items')->where('order_id', $placed->id)->update(['line_total' => 1])))
            ->toThrow(QueryException::class, 'order_items_line_total_check')
            ->and($attempt(fn () => DB::table('order_items')->where('order_id', $placed->id)->update(['qty' => 0, 'line_total' => 0])))
            ->toThrow(QueryException::class, 'order_items_qty_check');
    });

    it('keeps the status history append-only', function () {
        $placed = placeOrder(Customer::factory()->create());
        $history = OrderStatusHistory::where('order_id', $placed->id)->sole();

        expect(fn () => $history->update(['reason' => 'diubah']))->toThrow(LogicException::class)
            ->and(fn () => $history->delete())->toThrow(LogicException::class);
    });
});

describe('state machine (FSD §7)', function () {
    it('allows only the transitions of the order lifecycle', function (OrderStatus $from, OrderStatus $to, bool $allowed) {
        expect($from->canTransitionTo($to))->toBe($allowed);
    })->with([
        'pay' => [OrderStatus::PendingPayment, OrderStatus::Paid, true],
        'expire' => [OrderStatus::PendingPayment, OrderStatus::Expired, true],
        'cancel unpaid' => [OrderStatus::PendingPayment, OrderStatus::Cancelled, true],
        'ship unpaid' => [OrderStatus::PendingPayment, OrderStatus::Shipped, false],
        'process paid' => [OrderStatus::Paid, OrderStatus::Processing, true],
        'cancel paid' => [OrderStatus::Paid, OrderStatus::Cancelled, true],
        'ship processing' => [OrderStatus::Processing, OrderStatus::Shipped, true],
        'deliver' => [OrderStatus::Shipped, OrderStatus::Delivered, true],
        'fail delivery' => [OrderStatus::Shipped, OrderStatus::DeliveryFailed, true],
        'reship' => [OrderStatus::DeliveryFailed, OrderStatus::Shipped, true],
        'complete' => [OrderStatus::Delivered, OrderStatus::Completed, true],
        'pay expired' => [OrderStatus::Expired, OrderStatus::Paid, false],
        'pay cancelled' => [OrderStatus::Cancelled, OrderStatus::Paid, false],
        'pay twice' => [OrderStatus::Paid, OrderStatus::Paid, false],
        'reopen completed' => [OrderStatus::Completed, OrderStatus::Processing, false],
    ]);

    it('moves the status once and records who did it', function () {
        $placed = placeOrder(Customer::factory()->create());
        $machine = app(OrderStateMachine::class);

        $machine->transition($placed->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null, 'Xendit PAID');

        expect(Order::find($placed->id)->status)->toBe(OrderStatus::Paid)
            ->and(OrderStatusHistory::where('order_id', $placed->id)->latest('id')->first())
            ->from_status->toBe('pending_payment')
            ->to_status->toBe('paid')
            ->actor_type->toBe('payment')
            ->reason->toBe('Xendit PAID');

        // Proses kedua dengan status awal yang sudah basi tidak bisa memindahkan status lagi.
        expect(fn () => $machine->transition($placed->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null))
            ->toThrow(InvalidOrderTransition::class);
        expect(OrderStatusHistory::where('order_id', $placed->id)->count())->toBe(2);
    });

    it('refuses a transition outside the lifecycle without touching the order', function () {
        $placed = placeOrder(Customer::factory()->create());

        expect(fn () => app(OrderStateMachine::class)->transition($placed->id, OrderStatus::PendingPayment, OrderStatus::Shipped, 'admin', 1))
            ->toThrow(InvalidOrderTransition::class);
        expect(Order::find($placed->id)->status)->toBe(OrderStatus::PendingPayment);
    });

    it('does not yet cancel a paid order, which needs restocking and a refund', function () {
        $placed = placeOrder(Customer::factory()->create());
        $machine = app(OrderStateMachine::class);
        $machine->transition($placed->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);

        expect(fn () => $machine->transition($placed->id, OrderStatus::Paid, OrderStatus::Cancelled, 'admin', 1))
            ->toThrow(LogicException::class, 'belum didukung');
        expect(Order::find($placed->id)->status)->toBe(OrderStatus::Paid);
    });
});

describe('customer order API', function () {
    it('lists only the customer\'s own orders, newest first', function () {
        $customer = Customer::factory()->create();
        Carbon::setTestNow('2026-12-01 10:00:00');
        $older = placeOrder($customer);
        Carbon::setTestNow('2026-12-05 10:00:00');
        $newer = placeOrder($customer);
        placeOrder(Customer::factory()->create());

        $this->actingAs($customer, 'web')->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.ulid', $newer->ulid)
            ->assertJsonPath('data.0.number', $newer->number)
            ->assertJsonPath('data.0.status', 'pending_payment')
            ->assertJsonPath('data.0.status_label', 'Menunggu pembayaran')
            ->assertJsonPath('data.0.grand_total', 322_000)
            ->assertJsonPath('data.0.item_count', 2)
            ->assertJsonPath('data.1.ulid', $older->ulid)
            ->assertJsonMissingPath('data.0.id');
    });

    it('shows an order by its ulid with the snapshot lines', function () {
        $customer = Customer::factory()->create();
        $placed = placeOrder($customer);

        $this->actingAs($customer, 'web')->getJson("/api/v1/orders/{$placed->ulid}")
            ->assertOk()
            ->assertJsonPath('data.number', $placed->number)
            ->assertJsonPath('data.subtotal', 300_000)
            ->assertJsonPath('data.shipping_cost', 22_000)
            ->assertJsonPath('data.grand_total', 322_000)
            ->assertJsonPath('data.shipping_address.recipient_name', 'Siti')
            ->assertJsonPath('data.items.0.product_name', 'Gamis Katun')
            ->assertJsonPath('data.items.0.line_total', 300_000)
            ->assertJsonPath('data.can_cancel', true);
    });

    it('answers 404 for someone else\'s or an unknown order (AC-08)', function () {
        $placed = placeOrder(Customer::factory()->create());
        $intruder = Customer::factory()->create();

        $this->actingAs($intruder, 'web')->getJson("/api/v1/orders/{$placed->ulid}")->assertNotFound();
        $this->actingAs($intruder, 'web')->postJson("/api/v1/orders/{$placed->ulid}/cancel")->assertNotFound();
        $this->actingAs($intruder, 'web')->getJson('/api/v1/orders/01jf3q0000000000000000000a')->assertNotFound();
        $this->actingAs($intruder, 'web')->getJson("/api/v1/orders/{$placed->id}")->assertNotFound();

        expect(Order::find($placed->id)->status)->toBe(OrderStatus::PendingPayment);
    });

    it('is for logged-in customers only', function () {
        $this->getJson('/api/v1/orders')->assertUnauthorized();
    });
});

describe('cancelling', function () {
    it('lets the customer cancel an unpaid order and releases the reserved stock (FSD §7)', function () {
        Event::fake([OrderCancelled::class]);
        $customer = Customer::factory()->create();
        $variant = sellableVariant(available: 5);
        $placed = placeOrder($customer, [orderLine($variant, 2)]);
        app(ReservesStock::class)->reserve($placed->id, [new StockLine($variant->id, 2)], Carbon::now()->addHour());

        $this->actingAs($customer, 'web')->postJson("/api/v1/orders/{$placed->ulid}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.can_cancel', false);

        expect(Order::find($placed->id))
            ->status->toBe(OrderStatus::Cancelled)
            ->cancelled_at->not->toBeNull()
            ->cancel_reason->toBe('Dibatalkan pembeli')
            ->and(InventoryStock::find($variant->id)->reserved)->toBe(0)
            ->and(StockMovement::where('type', 'release')->where('reference_id', $placed->id)->sum('qty'))->toBe(2)
            ->and(OrderStatusHistory::where('order_id', $placed->id)->latest('id')->first())
            ->to_status->toBe('cancelled')
            ->actor_type->toBe('customer');
        Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $e) => $e->orderId === $placed->id);
    });

    it('refuses to cancel an order that is no longer unpaid with 409', function () {
        $customer = Customer::factory()->create();
        $placed = placeOrder($customer);
        app(OrderStateMachine::class)->transition($placed->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);

        $this->actingAs($customer, 'web')->postJson("/api/v1/orders/{$placed->ulid}/cancel")
            ->assertConflict()
            ->assertJsonPath('code', 'INVALID_ORDER_TRANSITION')
            ->assertJsonPath('message', 'Pesanan ini sudah tidak bisa dibatalkan.');

        expect(Order::find($placed->id)->status)->toBe(OrderStatus::Paid);
    });
});
