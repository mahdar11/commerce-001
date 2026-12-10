<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Contracts\Exceptions;

use RuntimeException;

final class PaymentNotAllowed extends RuntimeException
{
    public static function notAwaitingPayment(): self
    {
        return new self('Pesanan ini tidak menunggu pembayaran.');
    }

    public static function deadlinePassed(): self
    {
        return new self('Batas waktu pembayaran sudah lewat.');
    }
}
