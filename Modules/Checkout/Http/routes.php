<?php

use Illuminate\Support\Facades\Route;
use Modules\Checkout\Http\Controllers\CheckoutController;
use Modules\Checkout\Http\Controllers\CheckoutPageController;
use Modules\Checkout\Http\Middleware\RequireIdempotencyKey;

// Checkout wajib login dan email terverifikasi; 10/menit per pembeli (FSD §10).
Route::middleware(['web', 'auth:web', 'throttle:checkout', 'verified:customer.verification.notice', RequireIdempotencyKey::class])
    ->post('api/v1/checkout', CheckoutController::class)
    ->name('checkout.store');

// Tamu diarahkan ke login lalu kembali ke sini; keranjang tamu digabung saat login (AC-15).
Route::middleware(['web', 'auth:web', 'verified:customer.verification.notice'])
    ->get('checkout', CheckoutPageController::class)
    ->name('checkout.page');
