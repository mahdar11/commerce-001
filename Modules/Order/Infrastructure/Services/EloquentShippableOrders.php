<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use Modules\Order\Domain\Contracts\ShippableOrder;
use Modules\Order\Domain\Contracts\ShippableOrders;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\SharedKernel\Domain\ValueObjects\Money;

final class EloquentShippableOrders implements ShippableOrders
{
    public function find(int $orderId): ?ShippableOrder
    {
        $order = Order::query()->withSum('items as item_qty', 'qty')->find($orderId);

        if ($order === null) {
            return null;
        }

        $address = $order->shipping_address;
        $text = fn (string $key): string => is_scalar($address[$key] ?? null) ? trim((string) $address[$key]) : '';

        return new ShippableOrder(
            id: $order->id,
            number: $order->order_number,
            readyToShip: in_array($order->status, [OrderStatus::Paid, OrderStatus::Processing], true),
            recipientName: $text('recipient_name'),
            phone: $text('phone'),
            addressLine: $text('address_line'),
            district: $text('district'),
            city: $text('city'),
            postalCode: $text('postal_code'),
            goodsValue: Money::of($order->subtotal - $order->discount_total),
            itemQty: (int) $order->getAttribute('item_qty'),
            insured: $order->insurance_cost > 0,
        );
    }
}
