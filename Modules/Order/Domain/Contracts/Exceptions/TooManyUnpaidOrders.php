<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts\Exceptions;

use RuntimeException;

/** Pembeli masih punya terlalu banyak pesanan yang menahan stok tanpa dibayar. */
final class TooManyUnpaidOrders extends RuntimeException
{
    public static function limit(int $limit): self
    {
        return new self("Anda masih punya {$limit} pesanan yang belum dibayar. Bayar atau batalkan salah satu dulu.");
    }
}
