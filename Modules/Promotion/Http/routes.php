<?php

use Illuminate\Support\Facades\Route;
use Modules\Promotion\Http\Controllers\Admin\VoucherController;

// FSD §8, AC-09: voucher & promo hanya Super Admin (vouchers.manage).
Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:vouchers.manage'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('vouchers', VoucherController::class)->except(['show']);
    });
