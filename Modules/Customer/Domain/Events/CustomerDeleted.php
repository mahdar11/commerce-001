<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Events;

/**
 * Pembeli menghapus akunnya (NFR-10). Dikirim di dalam transaksi penghapusan, sehingga listener
 * sinkron yang menghapus data milik modulnya ikut atomik.
 */
final readonly class CustomerDeleted
{
    public function __construct(public int $customerId) {}
}
