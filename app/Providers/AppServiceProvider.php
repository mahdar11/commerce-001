<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Parameter route yang berisi id angka; parameter lain (slug, ulid, token) adalah teks. */
    private const ID_PARAMETERS = [
        'address', 'admin', 'application', 'attribute', 'attributeValue', 'banner', 'brand', 'category',
        'image', 'item', 'page', 'product', 'sizeChart', 'tag', 'variant', 'voucher',
    ];

    public function boot(): void
    {
        // Id yang bukan angka atau melebihi bigint langsung 404, bukan error dari PostgreSQL atau PHP.
        // Provider ini dimuat pertama, jadi pola ini berlaku untuk route semua modul.
        Route::patterns(array_fill_keys(self::ID_PARAMETERS, '[0-9]{1,18}'));
    }
}
