<?php

use Illuminate\Support\Facades\Route;

// Halaman storefront didaftarkan oleh modul masing-masing (Modules/*/Http/routes.php).

// Alamat yang tidak dikenal tetap lewat grup web, supaya halaman 404 tahu siapa yang sedang masuk.
Route::fallback(fn () => abort(404));
