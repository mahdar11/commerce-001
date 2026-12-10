<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PaymentLinkController;
use Modules\Payment\Http\Controllers\XenditInvoiceCallbackController;

Route::middleware(['web', 'auth:web', 'throttle:payments', 'verified:customer.verification.notice'])
    ->post('api/v1/orders/{order}/payment', PaymentLinkController::class)
    ->whereUlid('order')
    ->name('payments.link');

// Callback Xendit: tanpa sesi dan CSRF, diverifikasi lewat x-callback-token (FSD §5).
Route::middleware('throttle:xendit-callback')
    ->post('api/v1/webhooks/xendit/invoice', XenditInvoiceCallbackController::class)
    ->name('payments.xendit.invoice');
