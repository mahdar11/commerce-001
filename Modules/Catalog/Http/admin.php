<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\Admin\ActivateProductController;
use Modules\Catalog\Http\Controllers\Admin\ProductController;
use Modules\Catalog\Http\Controllers\Admin\VariantController;

// FSD §8: kelola produk, varian, kategori, size chart = Super Admin dan Admin Katalog.
Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:catalog.manage'])
    ->prefix('admin')
    ->name('admin.catalog.')
    ->group(function () {
        Route::resource('products', ProductController::class)->except(['show', 'destroy']);
        Route::post('products/{product}/activate', ActivateProductController::class)->name('products.activate');
        Route::post('products/{product}/variants', [VariantController::class, 'store'])->name('products.variants.store');
        Route::patch('variants/{variant}', [VariantController::class, 'update'])->name('variants.update');
    });
