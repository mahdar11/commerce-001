<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Contracts\Exceptions;

use RuntimeException;

/** Pesannya aman ditampilkan ke pembeli. */
final class PaymentUnavailable extends RuntimeException
{
    public static function gateway(): self
    {
        return new self('Link pembayaran belum bisa dibuat. Coba lagi dari halaman pesanan.');
    }
}
