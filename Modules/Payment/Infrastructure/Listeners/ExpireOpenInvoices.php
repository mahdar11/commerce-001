<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Order\Domain\Events\OrderCancelled;
use Modules\Order\Domain\Events\OrderExpired;
use Modules\Payment\Domain\Gateway\PaymentGateway;
use Modules\Payment\Infrastructure\Models\Payment;

/** Order batal/kedaluwarsa → link bayar Xendit dimatikan agar tidak bisa dibayar lagi (FSD §5). */
final class ExpireOpenInvoices implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'payments';

    public int $tries = 5;

    public function __construct(private readonly PaymentGateway $gateway) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(OrderCancelled|OrderExpired $event): void
    {
        $open = Payment::query()->where('order_id', $event->orderId)->where('status', 'pending')->get();

        foreach ($open as $payment) {
            $this->gateway->expireInvoice($payment->external_id);
            Payment::query()->whereKey($payment->id)->where('status', 'pending')->update(['status' => 'expired', 'updated_at' => now()]);
        }
    }
}
