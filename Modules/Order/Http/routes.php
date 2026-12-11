<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\AccountOrderPageController;
use Modules\Order\Http\Controllers\CustomerOrderController;

// Riwayat dan detail order pembeli (FSD §10). Hanya pemilik; order lain 404 (AC-08).
Route::middleware(['web', 'auth:web', 'throttle:orders'])
    ->prefix('api/v1/orders')
    ->name('orders.')
    ->group(function () {
        Route::get('/', [CustomerOrderController::class, 'index'])->name('index');
        Route::get('{order}', [CustomerOrderController::class, 'show'])->whereUlid('order')->name('show');
        Route::post('{order}/cancel', [CustomerOrderController::class, 'cancel'])->whereUlid('order')->name('cancel');
        Route::post('{order}/complaint', [CustomerOrderController::class, 'complaint'])->whereUlid('order')->name('complaint');
    });

Route::middleware(['web', 'auth:web'])
    ->prefix('account/orders')
    ->name('customer.orders.')
    ->group(function () {
        Route::get('/', [AccountOrderPageController::class, 'index'])->name('index');
        Route::get('{order}', [AccountOrderPageController::class, 'show'])->whereUlid('order')->name('show');
        Route::get('{order}/invoice', [AccountOrderPageController::class, 'invoice'])->whereUlid('order')->name('invoice');
    });
