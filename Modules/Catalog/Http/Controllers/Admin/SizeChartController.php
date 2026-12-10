<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Http\Requests\Admin\SizeChartRequest;
use Modules\Catalog\Infrastructure\Models\SizeChart;
use Modules\Catalog\Infrastructure\Queries\AdminSizeChartQuery;
use Modules\Catalog\Infrastructure\Services\SizeChartEditor;

/**
 * Size chart di panel admin (FR-06, FSD §8). SizeChartInUse dipetakan ke error form
 * "size_chart" oleh CatalogServiceProvider.
 */
final class SizeChartController
{
    public function __construct(
        private readonly AdminSizeChartQuery $query,
        private readonly SizeChartEditor $editor,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Catalog/Admin/SizeCharts/Index', ['sizeCharts' => $this->query->all()]);
    }

    public function create(): Response
    {
        return Inertia::render('Catalog/Admin/SizeCharts/Create');
    }

    public function store(SizeChartRequest $request): RedirectResponse
    {
        $chart = $this->editor->create($request->name(), $request->table());

        return $this->backToList("Size chart {$chart->name} disimpan.");
    }

    public function edit(SizeChart $sizeChart): Response
    {
        return Inertia::render('Catalog/Admin/SizeCharts/Edit', ['sizeChart' => $this->query->forEdit($sizeChart)]);
    }

    public function update(SizeChartRequest $request, SizeChart $sizeChart): RedirectResponse
    {
        $this->editor->update($sizeChart, $request->name(), $request->table());

        return $this->backToList("Size chart {$sizeChart->name} disimpan.");
    }

    public function destroy(SizeChart $sizeChart): RedirectResponse
    {
        $this->editor->delete($sizeChart);

        return $this->backToList("Size chart {$sizeChart->name} dihapus.");
    }

    private function backToList(string $message): RedirectResponse
    {
        return to_route('admin.catalog.size-charts.index')->with('flash.success', $message);
    }
}
