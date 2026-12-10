<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Order\Domain\Contracts\SalesRanking;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Http::fake();
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

/** Order satu gamis dengan status akhir $path (urutan transisi dari pending_payment). */
function orderThrough(OrderStatus ...$path): Order
{
    [, $order] = checkoutOneGamis(Customer::factory()->create());
    $from = OrderStatus::PendingPayment;
    foreach ($path as $to) {
        app(OrderStateMachine::class)->transition($order->id, $from, $to, 'system', null);
        $from = $to;
    }

    return $order;
}

function soldVariantOf(Order $order): int
{
    return OrderItem::query()->where('order_id', $order->id)->sole()->variant_id;
}

it('counts units from orders that were paid, and nothing from unpaid, expired or cancelled ones', function () {
    $paid = orderThrough(OrderStatus::Paid);
    $shipped = orderThrough(OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped);
    $pending = orderThrough();
    $expired = orderThrough(OrderStatus::Expired);
    $cancelled = orderThrough(OrderStatus::Cancelled);
    OrderItem::query()->where('order_id', $shipped->id)->update(['qty' => 3, 'line_total' => 450_000]);

    $units = app(SalesRanking::class)->unitsSoldByVariant(now()->subDays(30));

    expect($units)->toBe([soldVariantOf($shipped) => 3, soldVariantOf($paid) => 1])
        ->and($units)->not->toHaveKeys([soldVariantOf($pending), soldVariantOf($expired), soldVariantOf($cancelled)]);
});

it('only counts orders placed since the given moment', function () {
    $old = orderThrough(OrderStatus::Paid);
    Order::whereKey($old->id)->update(['created_at' => now()->subDays(40)]);
    $recent = orderThrough(OrderStatus::Paid);

    expect(app(SalesRanking::class)->unitsSoldByVariant(now()->subDays(30)))->toBe([soldVariantOf($recent) => 1]);
});
