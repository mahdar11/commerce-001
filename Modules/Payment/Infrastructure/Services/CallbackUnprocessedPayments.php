<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Services;

use Modules\Payment\Domain\Contracts\UnprocessedPayments;
use Modules\Payment\Infrastructure\Models\Payment;
use Modules\Payment\Infrastructure\Models\PaymentWebhookLog;

final class CallbackUnprocessedPayments implements UnprocessedPayments
{
    public function existFor(int $orderId): bool
    {
        return PaymentWebhookLog::query()
            ->where('provider', 'xendit')
            ->where('token_valid', true)
            ->whereNull('processed_at')
            ->whereIn('status', PaymentWebhookLog::PAID_STATUSES)
            ->whereIn('event_id', Payment::query()->where('provider', 'xendit')->where('order_id', $orderId)->select('external_id'))
            ->exists();
    }
}
