<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Events;

/**
 * Data pribadi di pesanan ini dihapus (NFR-10). Dikirim di dalam transaksinya, sehingga listener
 * sinkron yang menghapus data milik modulnya ikut atomik.
 */
final readonly class OrderPersonalDataErased
{
    public function __construct(public int $orderId) {}
}
