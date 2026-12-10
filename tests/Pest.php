<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

// Feature test di tests/Feature memakai aplikasi Laravel + PostgreSQL.
// Feature test di modul mendeklarasikan `uses(...)` sendiri di file-nya.
pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class)->in('Feature');

// Helper bersama untuk test keranjang.
require_once __DIR__.'/Feature/Cart/helpers.php';
require_once __DIR__.'/Feature/Checkout/helpers.php';
require_once __DIR__.'/Feature/Payment/helpers.php';
