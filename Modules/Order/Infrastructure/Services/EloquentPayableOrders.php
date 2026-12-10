<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use DateTimeImmutable;
use Modules\Order\Domain\Contracts\PayableLine;
use Modules\Order\Domain\Contracts\PayableOrder;
use Modules\Order\Domain\Contracts\PayableOrders;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\SharedKernel\Domain\ValueObjects\Money;

final class EloquentPayableOrders implements PayableOrders
{
    public function find(int $orderId): ?PayableOrder
    {
        return $this->toPayable(Order::query()->with('items')->find($orderId));
    }

    public function findForCustomer(int $customerId, string $ulid): ?PayableOrder
    {
        return $this->toPayable(Order::query()->with('items')->where('customer_id', $customerId)->where('ulid', strtolower($ulid))->first());
    }

    private function toPayable(?Order $order): ?PayableOrder
    {
        if ($order === null) {
            return null;
        }

        return new PayableOrder(
            $order->id,
            $order->ulid,
            $order->order_number,
            $order->customer_id,
            $order->status === OrderStatus::PendingPayment,
            Money::of($order->grand_total),
            Money::of($order->shipping_cost),
            Money::of($order->discount_total),
            DateTimeImmutable::createFromInterface($order->payment_expires_at),
            array_values($order->items->map(fn (OrderItem $item) => new PayableLine(
                trim("{$item->product_name} {$item->variant_label}"), $item->qty, Money::of($item->unit_price),
            ))->all()),
        );
    }
}
