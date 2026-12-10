<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\Admin\AdminOrderController;

// FSD §8: lihat order = Super Admin, Admin Order/CS, Staf Gudang. Tiap aksi punya izin sendiri.
Route::middleware(['web', 'auth:admin', 'admin.2fa'])
    ->prefix('admin/orders')
    ->name('admin.orders.')
    ->group(function () {
        Route::middleware('admin.permission:orders.view')->group(function () {
            Route::get('/', [AdminOrderController::class, 'index'])->name('index');
            Route::get('{order}', [AdminOrderController::class, 'show'])->whereUlid('order')->name('show');
        });
        Route::post('{order}/process', [AdminOrderController::class, 'process'])
            ->whereUlid('order')->middleware('admin.permission:orders.process')->name('process');
        Route::post('{order}/awb', [AdminOrderController::class, 'assignAwb'])
            ->whereUlid('order')->middleware('admin.permission:shipping.manual_awb')->name('awb');
        Route::get('{order}/label', [AdminOrderController::class, 'label'])
            ->whereUlid('order')->middleware('admin.permission:shipping.label')->name('label');
        Route::post('labels', [AdminOrderController::class, 'labels'])
            ->middleware('admin.permission:shipping.label')->name('labels');
        Route::post('{order}/ship', [AdminOrderController::class, 'ship'])
            ->whereUlid('order')->middleware('admin.permission:shipping.label')->name('ship');
        Route::post('{order}/hold', [AdminOrderController::class, 'hold'])
            ->whereUlid('order')->middleware('admin.permission:orders.process')->name('hold');
        Route::post('{order}/complete', [AdminOrderController::class, 'complete'])
            ->whereUlid('order')->middleware('admin.permission:orders.process')->name('complete');
        Route::post('{order}/cancel', [AdminOrderController::class, 'cancel'])
            ->whereUlid('order')->middleware('admin.permission:orders.cancel')->name('cancel');
    });
