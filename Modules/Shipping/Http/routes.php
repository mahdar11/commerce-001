<?php

use Illuminate\Support\Facades\Route;
use Modules\Shipping\Http\Controllers\LocationController;
use Modules\Shipping\Http\Controllers\ShippingQuoteController;

// Endpoint pembeli (FSD §10): member saja.
Route::middleware(['web', 'auth:web'])
    ->prefix('api/v1')
    ->name('shipping.')
    ->group(function () {
        Route::get('locations', [LocationController::class, 'index'])->middleware('throttle:locations')->name('locations.index');
        Route::post('shipping/quotes', ShippingQuoteController::class)->middleware('throttle:shipping-quotes')->name('quotes.store');
    });
