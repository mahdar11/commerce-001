<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Queries;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\Order\Domain\Contracts\DailySales;
use Modules\Order\Domain\Contracts\SalesFigures;
use Modules\Order\Domain\Contracts\SalesTotals;
use Modules\Order\Domain\Contracts\SoldOrder;
use Modules\Order\Domain\Contracts\VariantSales;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\SharedKernel\Domain\ValueObjects\Money;

final class EloquentSalesFigures implements SalesFigures
{
    private const CHUNK = 500;

    public function totals(DateTimeInterface $from, DateTimeInterface $until): SalesTotals
    {
        $row = $this->sold($from, $until)->toBase()->selectRaw(
            'count(*) as orders, coalesce(sum(subtotal), 0) as goods, coalesce(sum(discount_total), 0) as discount, '
            .'coalesce(sum(shipping_cost), 0) as shipping, coalesce(sum(grand_total), 0) as received',
        )->first();

        return new SalesTotals(
            orders: (int) ($row->orders ?? 0),
            units: (int) OrderItem::query()->whereIn('order_id', $this->sold($from, $until)->select('id'))->sum('qty'),
            goods: Money::of((int) ($row->goods ?? 0)),
            discount: Money::of((int) ($row->discount ?? 0)),
            shipping: Money::of((int) ($row->shipping ?? 0)),
            received: Money::of((int) ($row->received ?? 0)),
        );
    }

    public function byDay(DateTimeInterface $from, DateTimeInterface $until, string $timezone): array
    {
        $rows = $this->sold($from, $until)->toBase()
            ->selectRaw("to_char(paid_at AT TIME ZONE ?, 'YYYY-MM-DD') as day, count(*) as orders, sum(subtotal - discount_total) as net", [$timezone])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $days = [];
        foreach ($rows as $row) {
            $days[(string) $row->day] = new DailySales((int) $row->orders, Money::of((int) $row->net));
        }

        return $days;
    }

    public function byVariant(DateTimeInterface $from, DateTimeInterface $until): array
    {
        $rows = OrderItem::query()->toBase()
            ->whereIn('order_id', $this->sold($from, $until)->select('id'))
            ->groupBy('variant_id')
            ->selectRaw('variant_id, sum(qty) as units, sum(line_total) as revenue')
            ->get();

        $variants = [];
        foreach ($rows as $row) {
            $variants[(int) $row->variant_id] = new VariantSales((int) $row->units, Money::of((int) $row->revenue));
        }

        return $variants;
    }

    public function orders(DateTimeInterface $from, DateTimeInterface $until): iterable
    {
        $orders = $this->sold($from, $until)->withSum('items as units', 'qty')->orderBy('paid_at')->orderBy('id')->lazy(self::CHUNK);

        foreach ($orders as $order) {
            yield new SoldOrder(
                number: $order->order_number,
                paidAt: ($order->paid_at ?? $order->created_at)->toDateTimeImmutable(),
                statusLabel: $order->status->label(),
                units: (int) $order->getAttribute('units'),
                goods: Money::of($order->subtotal),
                discount: Money::of($order->discount_total),
                voucherCode: $order->voucher_code,
                shipping: Money::of($order->shipping_cost),
                insurance: Money::of($order->insurance_cost),
                total: Money::of($order->grand_total),
            );
        }
    }

    /** @return Builder<Order> */
    private function sold(DateTimeInterface $from, DateTimeInterface $until): Builder
    {
        return Order::query()
            ->whereIn('status', OrderStatus::sold())
            ->where('paid_at', '>=', Carbon::instance($from)->utc())
            ->where('paid_at', '<', Carbon::instance($until)->utc());
    }
}
