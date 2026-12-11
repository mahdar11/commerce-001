<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

// Feature test di tests/Feature memakai aplikasi Laravel + PostgreSQL.
// Feature test di modul mendeklarasikan `uses(...)` sendiri di file-nya.
pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class)->in('Feature');

// Helper bersama antar file test (fungsi global harus unik).
require_once __DIR__.'/Feature/Cart/helpers.php';
require_once __DIR__.'/Feature/Checkout/helpers.php';
require_once __DIR__.'/Feature/Order/helpers.php';
require_once __DIR__.'/Feature/Payment/helpers.php';
require_once __DIR__.'/Feature/Pricing/helpers.php';
require_once __DIR__.'/Feature/Promotion/helpers.php';
require_once __DIR__.'/Feature/Report/helpers.php';
