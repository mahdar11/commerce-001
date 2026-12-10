<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\SizeChart;

/**
 * Read model size chart untuk panel admin.
 */
final class AdminSizeChartQuery
{
    /**
     * @return list<array{id: int, name: string, columns: list<string>, sizes: list<string>, products_count: int}>
     */
    public function all(): array
    {
        $counts = $this->productCounts();

        return array_values(SizeChart::query()->orderBy('name')->get()->map(fn (SizeChart $chart) => [
            'id' => $chart->id,
            'name' => $chart->name,
            'columns' => $chart->columns,
            'sizes' => array_map(fn (array $row) => $row[0], $chart->rows),
            'products_count' => $counts[$chart->id] ?? 0,
        ])->all());
    }

    /**
     * @return array{id: int, name: string, columns: list<string>, rows: list<list<string>>, products_count: int}
     */
    public function forEdit(SizeChart $chart): array
    {
        return [
            'id' => $chart->id,
            'name' => $chart->name,
            'columns' => $chart->columns,
            'rows' => $chart->rows,
            'products_count' => Product::withTrashed()->where('size_chart_id', $chart->id)->count(),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function productCounts(): array
    {
        $counts = [];

        foreach (Product::withTrashed()->whereNotNull('size_chart_id')->groupBy('size_chart_id')->selectRaw('size_chart_id, count(*) as n')->get() as $row) {
            $counts[(int) $row->getAttribute('size_chart_id')] = (int) $row->getAttribute('n');
        }

        return $counts;
    }
}
