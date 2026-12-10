<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;

/**
 * Order milik satu pembeli. Id internal tidak pernah keluar; URL dan API memakai ulid (FSD §1).
 *
 * @phpstan-type OrderSummary array{ulid: string, number: string, status: string, status_label: string, grand_total: int, item_count: int, created_at: string}
 */
final class CustomerOrders
{
    private const PER_PAGE = 20;

    /**
     * @return LengthAwarePaginator<int, OrderSummary>
     */
    public function list(int $customerId): LengthAwarePaginator
    {
        /** @var LengthAwarePaginator<int, OrderSummary> */
        return Order::query()
            ->where('customer_id', $customerId)
            ->withSum('items as item_count', 'qty')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->through(fn (Order $order) => [
                'ulid' => $order->ulid,
                'number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'grand_total' => $order->grand_total,
                'item_count' => (int) $order->getAttribute('item_count'),
                'created_at' => $order->created_at->toIso8601String(),
            ]);
    }

    public function find(int $customerId, string $ulid): ?Order
    {
        return Order::query()->where('customer_id', $customerId)->where('ulid', strtolower($ulid))->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Order $order): array
    {
        $order->loadMissing('items');

        return [
            'ulid' => $order->ulid,
            'number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'subtotal' => $order->subtotal,
            'discount_total' => $order->discount_total,
            'shipping_cost' => $order->shipping_cost,
            'insurance_cost' => $order->insurance_cost,
            'grand_total' => $order->grand_total,
            'total_weight_g' => $order->total_weight_g,
            'shipping_address' => $order->shipping_address,
            'notes' => $order->notes,
            'payment_expires_at' => $order->payment_expires_at->toIso8601String(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'cancel_reason' => $order->cancel_reason,
            'created_at' => $order->created_at->toIso8601String(),
            'can_cancel' => $order->status === OrderStatus::PendingPayment,
            // Sama dengan syarat POST /orders/{ulid}/payment; server tetap mengecek ulang.
            'can_pay' => $order->status === OrderStatus::PendingPayment && $order->payment_expires_at->isFuture(),
            'items' => $order->items->map(fn (OrderItem $item) => [
                'variant_id' => $item->variant_id,
                'product_name' => $item->product_name,
                'variant_label' => $item->variant_label,
                'sku' => $item->sku,
                'unit_price' => $item->unit_price,
                'qty' => $item->qty,
                'line_total' => $item->line_total,
            ])->all(),
        ];
    }
}
