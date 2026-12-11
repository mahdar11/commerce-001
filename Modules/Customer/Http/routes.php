<?php

use Illuminate\Support\Facades\Route;
use Modules\Customer\Http\Controllers\AccountController;
use Modules\Customer\Http\Controllers\AccountDeletionController;
use Modules\Customer\Http\Controllers\AddressController;
use Modules\Customer\Http\Controllers\EmailVerificationController;
use Modules\Customer\Http\Controllers\GoogleLoginController;
use Modules\Customer\Http\Controllers\LoginController;
use Modules\Customer\Http\Controllers\PasswordResetController;
use Modules\Customer\Http\Controllers\ProfileController;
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
        // Login Google (FR-01); disembunyikan (404) bila kredensial belum diisi.
        Route::middleware('throttle:customer-google')->group(function () {
            Route::get('auth/google', [GoogleLoginController::class, 'redirect'])->name('google.redirect');
            Route::get('auth/google/callback', [GoogleLoginController::class, 'callback'])->name('google.callback');
        });
    });

    Route::middleware('auth:web')->group(function () {
        Route::get('account', [AccountController::class, 'show'])->name('account');
        Route::get('account/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('account/profile', [ProfileController::class, 'update'])->middleware('throttle:30,1')->name('profile.update');
        Route::put('account/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.change');
        // Hapus akun (NFR-10): konfirmasi lewat link bertanda tangan di email.
        Route::get('account/delete', [AccountDeletionController::class, 'show'])->name('account-deletion.show');
        Route::post('account/delete', [AccountDeletionController::class, 'store'])->middleware('throttle:6,1')->name('account-deletion.store');
        Route::get('account/deletion', [AccountDeletionController::class, 'pending'])->name('account-deletion.pending');
        Route::post('account/deletion/cancel', [AccountDeletionController::class, 'cancel'])->name('account-deletion.cancel');
        Route::middleware('signed')->group(function () {
            Route::get('account/delete/{customer}/{hash}', [AccountDeletionController::class, 'confirm'])->name('account-deletion.confirm');
            Route::delete('account/delete/{customer}/{hash}', [AccountDeletionController::class, 'destroy'])->name('account-deletion.destroy');
        });
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('account/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::get('account/addresses/create', [AddressController::class, 'create'])->name('addresses.create');
        Route::post('account/addresses', [AddressController::class, 'store'])->middleware('throttle:30,1')->name('addresses.store');
        Route::get('account/addresses/{address}/edit', [AddressController::class, 'edit'])->whereNumber('address')->name('addresses.edit');
        Route::put('account/addresses/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('addresses.update');
        Route::post('account/addresses/{address}/default', [AddressController::class, 'makeDefault'])->whereNumber('address')->name('addresses.default');
        Route::delete('account/addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');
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
