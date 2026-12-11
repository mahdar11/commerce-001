<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\HomeController;
use Modules\Catalog\Http\Controllers\SearchController;
use Modules\Catalog\Http\Controllers\ShowBrandController;
use Modules\Catalog\Http\Controllers\ShowCategoryController;
use Modules\Catalog\Http\Controllers\ShowProductController;
use Modules\Catalog\Http\Controllers\ShowTagController;
use Modules\Catalog\Http\Controllers\WishlistController;
use Modules\Catalog\Http\Requests\WishlistRequest;

Route::middleware('web')->group(function () {
    Route::get('/', HomeController::class)->name('catalog.home');
    Route::get('c/{slug}', ShowCategoryController::class)->name('catalog.category.show');
    Route::get('b/{slug}', ShowBrandController::class)->name('catalog.brand.show');
    Route::get('t/{slug}', ShowTagController::class)->name('catalog.tag.show');
    Route::get('search', SearchController::class)->name('catalog.search');
    Route::get('p/{slug}', ShowProductController::class)->name('catalog.product.show');
    // Tamu yang ingin menyimpan produk: login dulu lalu kembali ke produk.
    Route::get('p/{slug}/save', [WishlistController::class, 'login'])->where('slug', WishlistRequest::SLUG)->name('catalog.wishlist.login');
});

// Wishlist (FR-03): hanya pembeli yang login.
Route::middleware(['web', 'auth:web'])->group(function () {
    Route::get('account/wishlist', [WishlistController::class, 'index'])->name('catalog.wishlist.index');

    Route::middleware('throttle:wishlist')->prefix('api/v1/wishlist')->name('catalog.wishlist.')->group(function () {
        Route::post('/', [WishlistController::class, 'store'])->name('store');
        Route::delete('{slug}', [WishlistController::class, 'destroy'])->where('slug', WishlistRequest::SLUG)->name('destroy');
    });
});
