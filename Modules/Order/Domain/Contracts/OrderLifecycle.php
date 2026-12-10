<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;

/**
 * Transisi order yang dipicu modul lain (FSD §7). markPaid hanya untuk callback Xendit yang
 * tervalidasi (aturan 4 di CLAUDE.md).
 */
interface OrderLifecycle
{
    /**
     * pending_payment → paid; stok final dikurangi, event OrderPaid setelah commit.
     *
     * @throws InvalidOrderTransition
     */
    public function markPaid(int $orderId, string $paymentReference): void;

    /**
     * pending_payment → expired; reservasi stok dilepas, event OrderExpired setelah commit.
     *
     * @throws InvalidOrderTransition
     */
    public function expire(int $orderId, string $reason): void;
}
