<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\ShowProductController;

Route::middleware('web')
    ->get('p/{slug}', ShowProductController::class)
    ->name('catalog.product.show');
