<?php

use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\Controllers\TwoFactorSetupController;

Route::middleware(['web', 'auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Setup 2FA wajib sebelum admin boleh masuk panel (FSD §8).
        Route::get('two-factor/setup', TwoFactorSetupController::class)->name('two-factor.setup');
    });
