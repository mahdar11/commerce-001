<?php

use Illuminate\Support\Facades\Route;
use Modules\Cart\Http\Controllers\CartController;
use Modules\Cart\Http\Controllers\CartPageController;

// Grup web: sesi pembeli + cookie cart_token terenkripsi + CSRF untuk request dari storefront.
Route::middleware(['web', 'throttle:cart'])
    ->prefix('api/v1/cart')
    ->name('cart.')
    ->group(function () {
        Route::get('/', [CartController::class, 'show'])->name('show');
        Route::post('items', [CartController::class, 'store'])->name('items.store');
        Route::patch('items/{item}', [CartController::class, 'update'])->whereNumber('item')->name('items.update');
        Route::delete('items/{item}', [CartController::class, 'destroy'])->whereNumber('item')->name('items.destroy');
    });

Route::middleware('web')->get('cart', CartPageController::class)->name('cart.page');
