<?php

use Illuminate\Support\Facades\Route;
use Modules\Inventory\Http\Controllers\Admin\AdminStockController;

// FSD §8: penyesuaian stok (barang masuk, stock opname) = Super Admin dan Staf Gudang.
Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:inventory.adjust'])
    ->prefix('admin/inventory')
    ->name('admin.inventory.')
    ->group(function () {
        Route::get('/', [AdminStockController::class, 'index'])->name('index');
        Route::get('{variant}', [AdminStockController::class, 'show'])->name('show');
        Route::post('{variant}/receive', [AdminStockController::class, 'receive'])->name('receive');
        Route::post('{variant}/adjust', [AdminStockController::class, 'adjust'])->name('adjust');
    });
