<?php

use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\Controllers\Admin\AdminAccessController;
use Modules\Identity\Http\Controllers\Admin\AdminUserController;
use Modules\Identity\Http\Controllers\SetAdminPasswordController;
use Modules\Identity\Http\Controllers\TwoFactorSetupController;

Route::middleware(['web', 'auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Setup 2FA wajib sebelum admin boleh masuk panel (FSD §8).
        Route::get('two-factor/setup', TwoFactorSetupController::class)->name('two-factor.setup');
    });

// Link kata sandi dari email; yang membukanya belum masuk.
Route::middleware('web')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('password/{token}', [SetAdminPasswordController::class, 'edit'])->name('password.edit');
        Route::post('password', [SetAdminPasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.store');
    });

// FR-02, FSD §8: akun admin hanya dikelola Super Admin.
Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:users.manage'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('users', AdminUserController::class)->parameters(['users' => 'admin'])->except(['show', 'destroy']);

        Route::controller(AdminAccessController::class)->prefix('users/{admin}')->name('users.')->group(function () {
            Route::post('deactivate', 'deactivate')->name('deactivate');
            Route::post('activate', 'activate')->name('activate');
            Route::post('reset-two-factor', 'resetTwoFactor')->name('reset-two-factor');
            Route::post('invite', 'invite')->name('invite');
        });
    });
