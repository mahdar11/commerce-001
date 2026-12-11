<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Modules\Cart\Infrastructure\Models\CartItem;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Shipping\Domain\Contracts\ShippingQuoter;
use Modules\Shipping\Domain\Contracts\ShippingQuotes;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

/** Laporan keamanan 2026-12-12, S3 dan S4: stok tidak boleh ditahan lewat pesanan ganda atau pesanan yang tidak dibayar. */
beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'x', 'timeout' => 10],
    ]);
    Http::fake();
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

/** Pembeli yang sudah punya $count pesanan belum dibayar, dan satu barang lagi di keranjang. */
function buyerWithUnpaidOrders(int $count): array
{
    [$customer, $address] = buyerWithAddress();
    $variant = sellableVariant(available: 9);
    $body = ['address_id' => $address->id, 'shipping_service' => 'REG'];

    for ($i = 1; $i <= $count; $i++) {
        addToCart($customer, $variant, 1);
        checkout($customer, $body, "kunci-ke-000{$i}")->assertCreated();
    }
    addToCart($customer, $variant, 1);

    return [$customer, $body, $variant];
}

it('orders a cart once, even when another checkout empties it in between (S3)', function () {
    [$customer, $address] = buyerWithAddress();
    $variant = sellableVariant(available: 5);
    addToCart($customer, $variant, 1);

    // Ongkir dihitung setelah isi keranjang dibaca; di sela itu checkout lain selesai lebih dulu.
    $real = app(ShippingQuoter::class);
    app()->bind(ShippingQuoter::class, fn () => new class($real) implements ShippingQuoter
    {
        public function __construct(private ShippingQuoter $real) {}

        public function quote(int $shippingLocationId, int $itemsWeightG): ShippingQuotes
        {
            CartItem::query()->delete();

            return $this->real->quote($shippingLocationId, $itemsWeightG);
        }
    });

    checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'CART_CHANGED')
        ->assertJsonStructure(['errors' => ['cart']]);

    expect(Order::count())->toBe(0)
        ->and(InventoryStock::find($variant->id)->reserved)->toBe(0);
});

describe('unpaid orders per buyer (S4)', function () {
    it('refuses a fourth order while three are unpaid, and keeps the cart', function () {
        [$customer, $body, $variant] = buyerWithUnpaidOrders(3);

        checkout($customer, $body, 'kunci-ke-0004')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'TOO_MANY_UNPAID_ORDERS')
            ->assertJsonPath('errors.orders.0', 'Anda masih punya 3 pesanan yang belum dibayar. Bayar atau batalkan salah satu dulu.');

        expect(Order::count())->toBe(3)
            ->and(InventoryStock::find($variant->id)->reserved)->toBe(3)
            ->and(CartItem::count())->toBe(1);
    });

    it('allows a new order once one is paid, cancelled or expired', function (OrderStatus $status) {
        [$customer, $body] = buyerWithUnpaidOrders(3);
        Order::query()->whereKey(Order::min('id'))->update(['status' => $status]);

        checkout($customer, $body, 'kunci-ke-0004')->assertCreated();
    })->with([OrderStatus::Paid, OrderStatus::Cancelled, OrderStatus::Expired]);

    it('counts only the orders of the buyer themself', function () {
        buyerWithUnpaidOrders(3);
        [$other, $address] = buyerWithAddress(Customer::factory()->create());
        addToCart($other, sellableVariant(available: 5), 1);

        checkout($other, ['address_id' => $address->id, 'shipping_service' => 'REG'], 'kunci-lain-0001')->assertCreated();
    });

    it('follows the configured limit', function () {
        config(['order.max_unpaid_per_customer' => 1]);
        [$customer, $body] = buyerWithUnpaidOrders(1);

        checkout($customer, $body, 'kunci-ke-0002')->assertUnprocessable();
    });
});
