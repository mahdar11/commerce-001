<?php

declare(strict_types=1);

namespace Modules\Order\Console;

use Illuminate\Console\Command;
use Modules\Order\Infrastructure\Services\OrderPersonalData;

final class EraseExpiredPersonalData extends Command
{
    protected $signature = 'orders:erase-expired-personal-data';

    protected $description = 'Hapus data pribadi di pesanan arsip yang masa simpannya habis';

    public function handle(OrderPersonalData $orders): int
    {
        $this->info($orders->eraseExpired().' pesanan dibersihkan dari data pribadi.');

        return self::SUCCESS;
    }
}
