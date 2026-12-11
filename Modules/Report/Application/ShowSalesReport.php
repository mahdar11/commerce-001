<?php

declare(strict_types=1);

namespace Modules\Report\Application;

use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Order\Domain\Contracts\SalesFigures;
use Modules\Report\Domain\ValueObjects\ReportPeriod;

/** Halaman laporan penjualan (FR-17). */
final class ShowSalesReport
{
    private const TOP_PRODUCTS = 10;

    public function __construct(
        private readonly SalesFigures $sales,
        private readonly VariantDirectory $variants,
    ) {}

    /**
     * @return array{period: array{from: string, to: string}, totals: array<string, int>, bucket: string, series: list<array{date: string, orders: int, net: int}>, top_products: list<array{product_id: int, name: string, units: int, revenue: int}>}
     */
    public function __invoke(ReportPeriod $period): array
    {
        $totals = $this->sales->totals($period->from(), $period->until());

        return [
            'period' => $period->dates(),
            'totals' => [
                'orders' => $totals->orders,
                'units' => $totals->units,
                'goods' => $totals->goods->amount,
                'discount' => $totals->discount->amount,
                'net' => $totals->net()->amount,
                'shipping' => $totals->shipping->amount,
                'received' => $totals->received->amount,
            ],
            'bucket' => $period->bucket(),
            'series' => $this->series($period),
            'top_products' => $this->topProducts($period),
        ];
    }

    /** @return list<array{date: string, orders: int, net: int}> */
    private function series(ReportPeriod $period): array
    {
        $bars = [];
        foreach ($period->buckets() as $date) {
            $bars[$date] = ['date' => $date, 'orders' => 0, 'net' => 0];
        }

        foreach ($this->sales->byDay($period->from(), $period->until(), ReportPeriod::TIMEZONE) as $day => $sales) {
            $date = $period->bucketOf($day);
            $bars[$date]['date'] = $date;
            $bars[$date]['orders'] = ($bars[$date]['orders'] ?? 0) + $sales->orders;
            $bars[$date]['net'] = ($bars[$date]['net'] ?? 0) + $sales->net->amount;
        }

        return array_values($bars);
    }

    /** @return list<array{product_id: int, name: string, units: int, revenue: int}> */
    private function topProducts(ReportPeriod $period): array
    {
        $sold = $this->sales->byVariant($period->from(), $period->until());
        $products = [];

        foreach ($this->variants->find(array_keys($sold)) as $variantId => $variant) {
            $product = $products[$variant->productId] ?? ['product_id' => $variant->productId, 'name' => $variant->productName, 'units' => 0, 'revenue' => 0];
            $product['units'] += $sold[$variantId]->units;
            $product['revenue'] += $sold[$variantId]->revenue->amount;
            $products[$variant->productId] = $product;
        }

        usort($products, fn (array $a, array $b) => [$b['units'], $b['revenue'], $a['name']] <=> [$a['units'], $a['revenue'], $b['name']]);

        return array_slice($products, 0, self::TOP_PRODUCTS);
    }
}
