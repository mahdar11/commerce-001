<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use DateTimeInterface;
use Modules\Order\Domain\Contracts\SalesRanking;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\OrderItem;

final class EloquentSalesRanking implements SalesRanking
{
    /** Status yang berarti barang sudah dibayar dan tetap terjual. */
    private const SOLD = [
        OrderStatus::Paid,
        OrderStatus::Processing,
        OrderStatus::Shipped,
        OrderStatus::Delivered,
        OrderStatus::Completed,
        OrderStatus::DeliveryFailed,
    ];

    public function unitsSoldByVariant(DateTimeInterface $since): array
    {
        $rows = OrderItem::query()
            ->toBase()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', array_map(fn (OrderStatus $status) => $status->value, self::SOLD))
            ->where('orders.created_at', '>=', $since)
            ->groupBy('order_items.variant_id')
            ->orderByRaw('sum(order_items.qty) desc')
            ->orderBy('order_items.variant_id')
            ->selectRaw('order_items.variant_id, sum(order_items.qty) as units')
            ->get();

        $units = [];
        foreach ($rows as $row) {
            $units[(int) $row->variant_id] = (int) $row->units;
        }

        return $units;
    }
}
