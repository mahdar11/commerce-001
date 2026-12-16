<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\Admin\ActivateProductController;
use Modules\Catalog\Http\Controllers\Admin\AttributeController;
use Modules\Catalog\Http\Controllers\Admin\BrandController;
use Modules\Catalog\Http\Controllers\Admin\CategoryController;
use Modules\Catalog\Http\Controllers\Admin\DeactivateProductController;
use Modules\Catalog\Http\Controllers\Admin\GroupPriceController;
use Modules\Catalog\Http\Controllers\Admin\ProductController;
use Modules\Catalog\Http\Controllers\Admin\ProductImageController;
use Modules\Catalog\Http\Controllers\Admin\SizeChartController;
use Modules\Catalog\Http\Controllers\Admin\TagController;
use Modules\Catalog\Http\Controllers\Admin\VariantController;

// FSD §8: kelola produk, varian, kategori, brand, tag, size chart = Super Admin dan Admin Katalog.
Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:catalog.manage'])
    ->prefix('admin')
    ->name('admin.catalog.')
    ->group(function () {
        Route::resource('products', ProductController::class)->except(['show', 'destroy']);
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::get('attributes', [AttributeController::class, 'index'])->name('attributes.index');
        Route::post('attributes/{attribute}/values', [AttributeController::class, 'storeValue'])->name('attributes.values.store');
        Route::patch('attribute-values/{attributeValue}', [AttributeController::class, 'updateValue'])->name('attribute-values.update');
        Route::delete('attribute-values/{attributeValue}', [AttributeController::class, 'destroyValue'])->name('attribute-values.destroy');
        Route::resource('brands', BrandController::class)->except(['show']);
        Route::resource('tags', TagController::class)->except(['show']);
        Route::resource('size-charts', SizeChartController::class)->except(['show'])->parameters(['size-charts' => 'sizeChart']);
        Route::post('products/{product}/activate', ActivateProductController::class)->name('products.activate');
        Route::post('products/{product}/deactivate', DeactivateProductController::class)->name('products.deactivate');
        Route::post('products/{product}/variants', [VariantController::class, 'store'])->name('products.variants.store');
        Route::patch('variants/{variant}', [VariantController::class, 'update'])->name('variants.update');
        Route::delete('variants/{variant}', [VariantController::class, 'destroy'])->name('variants.destroy');
        Route::post('products/{product}/images', [ProductImageController::class, 'store'])->name('products.images.store');
        Route::put('products/{product}/images/order', [ProductImageController::class, 'reorder'])->name('products.images.reorder');
        Route::patch('images/{image}', [ProductImageController::class, 'update'])->name('images.update');
        Route::delete('images/{image}', [ProductImageController::class, 'destroy'])->name('images.destroy');
    });

// FSD §8: harga reseller = Super Admin dan Admin Katalog (izin resellers.price), terpisah dari catalog.price.
Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:resellers.price'])
    ->prefix('admin')
    ->name('admin.catalog.')
    ->group(function () {
        Route::get('products/{product}/group-prices', [GroupPriceController::class, 'edit'])->name('products.group-prices.edit');
        Route::put('products/{product}/group-prices', [GroupPriceController::class, 'update'])->name('products.group-prices.update');
    });
