<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Contracts;

/** Bukti bayar untuk invoice dan riwayat order. */
interface PaymentReceipts
{
    /** Pembayaran lunas order ini; null bila order belum pernah dibayar. */
    public function paidFor(int $orderId): ?PaymentReceipt;
}
