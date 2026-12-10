<?php

declare(strict_types=1);

namespace Modules\Inventory\Console;

use Illuminate\Console\Command;
use Modules\Inventory\Domain\Contracts\ReleasesExpiredReservations;

final class ReleaseExpiredReservations extends Command
{
    protected $signature = 'inventory:release-expired';

    protected $description = 'Lepaskan reservasi stok yang melewati batas waktu bayar';

    public function handle(ReleasesExpiredReservations $releaser): int
    {
        $released = $releaser->releaseExpired(now());

        $this->info("Reservasi kedaluwarsa dilepas: {$released}");

        return self::SUCCESS;
    }
}
