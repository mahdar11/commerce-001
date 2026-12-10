<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use DateTimeInterface;

/**
 * Penjualan per varian untuk urutan "terlaris" di katalog (FSD §2). Hanya order yang sudah
 * dibayar dan tidak dibatalkan; order menunggu bayar atau kedaluwarsa tidak dihitung.
 */
interface SalesRanking
{
    /** @return array<int, int> unit terjual per variant id, terbanyak dulu */
    public function unitsSoldByVariant(DateTimeInterface $since): array;
}
