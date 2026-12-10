<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

/**
 * Melepas reservasi satu order yang dibatalkan atau kedaluwarsa (FSD §7).
 */
interface ReleasesOrderReservations
{
    /**
     * Idempoten: reservasi yang sudah dilepas atau di-commit tidak disentuh.
     *
     * @return int jumlah reservasi yang dilepas
     */
    public function releaseForOrder(int $orderId): int;
}
