<?php

use Illuminate\Support\Facades\Route;

// Storefront belum dibangun (Fase 1B). Sementara root mengarah ke panel admin.
Route::redirect('/', '/admin');
