<?php

use Illuminate\Support\Facades\Route;
use Modules\Report\Http\Controllers\DashboardController;
use Modules\Report\Http\Controllers\SalesReportController;

Route::middleware(['web', 'auth:admin', 'admin.2fa'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->middleware('admin.permission:admin.access')->name('dashboard');

        // FSD §8: laporan = Super Admin (dengan ekspor) dan Admin Order (lihat saja).
        Route::get('reports/sales', [SalesReportController::class, 'show'])->middleware('admin.permission:reports.view')->name('reports.sales');
        Route::get('reports/sales/export', [SalesReportController::class, 'export'])->middleware('admin.permission:reports.export')->name('reports.sales.export');
    });
