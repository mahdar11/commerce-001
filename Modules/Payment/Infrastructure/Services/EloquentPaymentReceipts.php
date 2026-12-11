<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Services;

use Modules\Payment\Domain\Contracts\PaymentReceipt;
use Modules\Payment\Domain\Contracts\PaymentReceipts;
use Modules\Payment\Infrastructure\Models\Payment;

final class EloquentPaymentReceipts implements PaymentReceipts
{
    public function paidFor(int $orderId): ?PaymentReceipt
    {
        $payment = Payment::query()
            ->where('order_id', $orderId)
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->orderBy('paid_at')
            ->first(['method', 'paid_at']);

        return $payment?->paid_at === null ? null : new PaymentReceipt($payment->method, $payment->paid_at->toDateTimeImmutable());
    }
}
