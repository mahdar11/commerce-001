<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Listeners;

use Modules\Order\Domain\Events\OrderPersonalDataErased;
use Modules\Payment\Infrastructure\Models\Payment;
use Modules\Payment\Infrastructure\Models\PaymentWebhookLog;

/** Respons dan callback Xendit memuat nama dan email pembeli; nominal dan id invoice tetap disimpan. */
final class ErasePaymentPersonalData
{
    public function handle(OrderPersonalDataErased $event): void
    {
        foreach (Payment::query()->where('order_id', $event->orderId)->get() as $payment) {
            Payment::query()->whereKey($payment->id)->update(['raw_response' => null, 'invoice_url' => '']);
            PaymentWebhookLog::query()->where('provider', $payment->provider)->where('event_id', $payment->external_id)->update(['payload' => null]);
        }
    }
}
