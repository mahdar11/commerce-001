<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use Modules\Order\Domain\Contracts\OrderSummaries;
use Modules\Order\Domain\Contracts\OrderSummary;
use Modules\Order\Domain\Contracts\OrderSummaryLine;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\SharedKernel\Domain\ValueObjects\Money;

final class EloquentOrderSummaries implements OrderSummaries
{
    public function find(int $orderId): ?OrderSummary
    {
        $order = Order::query()->with('items')->find($orderId);

        return $order === null ? null : new OrderSummary(
            id: $order->id,
            ulid: $order->ulid,
            number: $order->order_number,
            customerId: $order->customer_id,
            subtotal: Money::of($order->subtotal),
            discountTotal: Money::of($order->discount_total),
            voucherCode: $order->voucher_code,
            shippingCost: Money::of($order->shipping_cost),
            grandTotal: Money::of($order->grand_total),
            paymentExpiresAt: $order->payment_expires_at->toDateTimeImmutable(),
            cancelReason: $order->cancel_reason,
            lines: array_values($order->items->map(fn (OrderItem $item) => new OrderSummaryLine(
                $item->product_name, $item->variant_label, $item->qty, Money::of($item->line_total),
            ))->all()),
        );
    }
}
