<?php

use Illuminate\Support\Facades\Route;
use Modules\Customer\Http\Controllers\AccountController;
use Modules\Customer\Http\Controllers\EmailVerificationController;
use Modules\Customer\Http\Controllers\LoginController;
use Modules\Customer\Http\Controllers\PasswordResetController;
use Modules\Customer\Http\Controllers\RegisterController;
use Modules\Customer\Http\Controllers\ResellerApplicationController;

// Akun pembeli (guard web). Nama route memakai awalan customer. karena login/logout dipakai Fortify untuk admin.
Route::middleware('web')->name('customer.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:customer-login')->name('login.store');
        Route::get('register', [RegisterController::class, 'create'])->name('register');
        Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:customer-register')->name('register.store');
        Route::get('forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
        Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
        Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
    });

    Route::middleware('auth:web')->group(function () {
        Route::get('account', [AccountController::class, 'show'])->name('account');
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('account/reseller', [ResellerApplicationController::class, 'show'])->name('reseller');
        // Pengaju wajib email terverifikasi (menahan pendaftaran palsu).
        Route::post('account/reseller', [ResellerApplicationController::class, 'store'])
            ->middleware(['verified:customer.verification.notice', 'throttle:6,1'])->name('reseller.store');
        Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
        Route::get('email/verify/{customer}/{hash}', [EmailVerificationController::class, 'verify'])
            ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('email/verification-notification', [EmailVerificationController::class, 'resend'])
            ->middleware('throttle:6,1')->name('verification.send');
    });
});
