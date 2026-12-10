<?php

use Illuminate\Support\Facades\Route;
use Modules\Customer\Http\Controllers\Admin\ResellerReviewController;

// FSD §8: setujui akun reseller = Super Admin dan Admin Order/CS.
Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:resellers.approve'])
    ->prefix('admin/resellers')
    ->name('admin.resellers.')
    ->group(function () {
        Route::get('/', [ResellerReviewController::class, 'index'])->name('index');
        Route::post('{application}/approve', [ResellerReviewController::class, 'approve'])->name('approve');
        Route::post('{application}/reject', [ResellerReviewController::class, 'reject'])->name('reject');
        Route::post('{application}/revoke', [ResellerReviewController::class, 'revoke'])->name('revoke');
    });
