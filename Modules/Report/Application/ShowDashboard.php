<?php

declare(strict_types=1);

namespace Modules\Report\Application;

use Modules\Inventory\Domain\Contracts\StockAlerts;
use Modules\Order\Domain\Contracts\OrderWorkload;
use Modules\Order\Domain\Contracts\SalesFigures;
use Modules\Report\Domain\ValueObjects\ReportPeriod;

/** Dasbor admin (FSD §8): penjualan hari ini, pesanan yang perlu dikerjakan, dan stok menipis. */
final class ShowDashboard
{
    private const STOCK_ITEMS = 5;

    public function __construct(
        private readonly SalesFigures $sales,
        private readonly OrderWorkload $orders,
        private readonly StockAlerts $stock,
    ) {}

    /**
     * Bagian yang tidak boleh dilihat admin ini bernilai null.
     *
     * @return array{sales: array<string, array{orders: int, net: int}>|null, orders: array<string, int>|null, stock: array{low: int, out: int, items: list<array<string, int|string>>}|null}
     */
    public function __invoke(bool $showSales, bool $showOrders, bool $showStock): array
    {
        return [
            'sales' => $showSales ? ['today' => $this->day(0), 'yesterday' => $this->day(1)] : null,
            'orders' => $showOrders ? $this->orders->counts() : null,
            'stock' => $showStock ? $this->stock() : null,
        ];
    }

    /** @return array{orders: int, net: int} */
    private function day(int $daysAgo): array
    {
        $period = ReportPeriod::day($daysAgo);
        $totals = $this->sales->totals($period->from(), $period->until());

        return ['orders' => $totals->orders, 'net' => $totals->net()->amount];
    }

    /** @return array{low: int, out: int, items: list<array<string, int|string>>} */
    private function stock(): array
    {
        $counts = $this->stock->counts();

        return ['low' => $counts['low'], 'out' => $counts['out'], 'items' => $this->stock->lowest(self::STOCK_ITEMS)];
    }
}
