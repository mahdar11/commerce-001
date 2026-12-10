<?php

use Illuminate\Support\Facades\Route;
use Modules\Customer\Http\Controllers\AccountController;
use Modules\Customer\Http\Controllers\LoginController;
use Modules\Customer\Http\Controllers\RegisterController;

// Akun pembeli (guard web). Nama route memakai awalan customer. karena login/logout dipakai Fortify untuk admin.
Route::middleware('web')->name('customer.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:customer-login')->name('login.store');
        Route::get('register', [RegisterController::class, 'create'])->name('register');
        Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:customer-register')->name('register.store');
    });

    Route::middleware('auth:web')->group(function () {
        Route::get('account', [AccountController::class, 'show'])->name('account');
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    });
});
