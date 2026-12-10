<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\HomeController;
use Modules\Catalog\Http\Controllers\SearchController;
use Modules\Catalog\Http\Controllers\ShowCategoryController;
use Modules\Catalog\Http\Controllers\ShowProductController;

Route::middleware('web')->group(function () {
    Route::get('/', HomeController::class)->name('catalog.home');
    Route::get('c/{slug}', ShowCategoryController::class)->name('catalog.category.show');
    Route::get('search', SearchController::class)->name('catalog.search');
    Route::get('p/{slug}', ShowProductController::class)->name('catalog.product.show');
});
