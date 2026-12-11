<?php

declare(strict_types=1);

namespace Modules\Report\Http\Controllers;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Report\Application\SalesCsv;
use Modules\Report\Application\ShowSalesReport;
use Modules\Report\Http\Requests\SalesReportRequest;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan penjualan (FR-17). */
final class SalesReportController
{
    public function show(SalesReportRequest $request, ShowSalesReport $show): Response
    {
        $admin = $request->user('admin');

        return Inertia::render('Report/Admin/Sales', [
            ...$show($request->period()),
            'can_export' => $admin instanceof Authorizable && $admin->can('reports.export'),
        ]);
    }

    public function export(SalesReportRequest $request, SalesCsv $csv): StreamedResponse
    {
        $period = $request->period();
        $dates = $period->dates();

        return response()->streamDownload(function () use ($csv, $period): void {
            $output = fopen('php://output', 'w') ?: throw new RuntimeException('Keluaran CSV tidak bisa dibuka.');
            $csv->write($period, $output);
            fclose($output);
        }, "penjualan-{$dates['from']}-sd-{$dates['to']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
