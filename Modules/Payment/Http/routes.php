<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PaymentLinkController;

Route::middleware(['web', 'auth:web', 'throttle:payments', 'verified:customer.verification.notice'])
    ->post('api/v1/orders/{order}/payment', PaymentLinkController::class)
    ->whereUlid('order')
    ->name('payments.link');
