<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Contracts;

/** Untuk modul Order: jangan menutup order yang pembayarannya sedang menunggu diproses. */
interface UnprocessedPayments
{
    /** Xendit sudah mengabarkan order ini dibayar, tetapi kabarnya belum selesai diproses. */
    public function existFor(int $orderId): bool;
}
