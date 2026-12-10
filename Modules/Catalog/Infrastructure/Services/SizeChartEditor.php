<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Exceptions\SizeChartInUse;
use Modules\Catalog\Domain\ValueObjects\SizeChartTable;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\SizeChart;

/**
 * Tambah, ubah, dan hapus size chart (FR-06). Isi tabel selalu lewat SizeChartTable.
 */
final class SizeChartEditor
{
    public function create(string $name, SizeChartTable $table): SizeChart
    {
        return SizeChart::fromTable($name, $table);
    }

    /**
     * Perubahan langsung berlaku untuk semua produk yang memakai size chart ini.
     */
    public function update(SizeChart $chart, string $name, SizeChartTable $table): SizeChart
    {
        $chart->update(['name' => $name, 'columns' => $table->columns, 'rows' => $table->rows]);

        return $chart;
    }

    public function delete(SizeChart $chart): void
    {
        DB::transaction(function () use ($chart): void {
            SizeChart::query()->whereKey($chart->id)->lockForUpdate()->firstOrFail();

            // Produk yang diarsipkan (soft delete) tetap merujuk size chart lewat FK.
            $products = Product::withTrashed()->where('size_chart_id', $chart->id)->count();

            if ($products > 0) {
                throw SizeChartInUse::byProducts($products);
            }

            $chart->delete();
        });
    }
}
