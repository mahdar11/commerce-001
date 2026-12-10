<?php

use Illuminate\Support\Facades\Route;
use Modules\Shipping\Http\Controllers\LocationController;

// Pencarian kecamatan untuk form alamat (FSD §10): member saja.
Route::middleware(['web', 'auth:web', 'throttle:locations'])
    ->prefix('api/v1')
    ->name('shipping.')
    ->group(function () {
        Route::get('locations', [LocationController::class, 'index'])->name('locations.index');
    });
