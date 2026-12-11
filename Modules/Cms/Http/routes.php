<?php

use Illuminate\Support\Facades\Route;
use Modules\Cms\Http\Controllers\Admin\BannerController;
use Modules\Cms\Http\Controllers\Admin\PageController;
use Modules\Cms\Http\Controllers\ShowPageController;
use Modules\Cms\Http\Requests\PageRequest;

Route::middleware('web')->get('info/{slug}', ShowPageController::class)->where('slug', PageRequest::SLUG)->name('cms.page.show');

// FSD §8: banner & halaman CMS = Super Admin dan Admin Katalog (cms.manage).
Route::middleware(['web', 'auth:admin', 'admin.2fa', 'admin.permission:cms.manage'])
    ->prefix('admin')
    ->name('admin.cms.')
    ->group(function () {
        Route::resource('pages', PageController::class)->except(['show']);
        Route::resource('banners', BannerController::class)->except(['show']);
    });
