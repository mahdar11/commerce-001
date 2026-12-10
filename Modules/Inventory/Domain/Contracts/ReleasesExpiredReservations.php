<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

use Illuminate\Support\Carbon;

/**
 * Melepas reservasi yang sudah melewati batas waktu bayar (AC-02).
 */
interface ReleasesExpiredReservations
{
    /**
     * @return int jumlah reservasi yang dilepas
     */
    public function releaseExpired(Carbon $now): int;
}
