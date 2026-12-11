<?php

declare(strict_types=1);

namespace Modules\Order\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as Config;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Contracts\OrderLifecycle;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Payment\Domain\Contracts\UnprocessedPayments;

/** AC-02: order yang lewat batas bayar (+ masa tenggang) menjadi expired dan stoknya dilepas. */
final class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Kedaluwarsakan order yang tidak dibayar sampai batas waktu';

    public function handle(OrderLifecycle $orders, UnprocessedPayments $payments, Config $config): int
    {
        $cutoff = now()->subMinutes((int) $config->get('order.expire_grace_minutes'));
        $latest = now()->subMinutes((int) $config->get('order.expire_hold_minutes'));
        $expired = 0;

        Order::query()
            ->where('status', OrderStatus::PendingPayment->value)
            ->where('payment_expires_at', '<=', $cutoff)
            ->orderBy('id')
            ->each(function (Order $order) use ($orders, $payments, $latest, &$expired): void {
                // Pembeli mungkin sudah membayar: beri waktu callback-nya diproses, selama stoknya masih ditahan.
                if ($order->payment_expires_at->isAfter($latest) && $payments->existFor($order->id)) {
                    return;
                }

                try {
                    $orders->expire($order->id, 'Batas waktu pembayaran habis');
                    $expired++;
                } catch (InvalidOrderTransition) {
                    // Callback PAID datang bersamaan: biarkan status dari pembayaran.
                }
            });

        $this->info("{$expired} order kedaluwarsa.");

        return self::SUCCESS;
    }
}
