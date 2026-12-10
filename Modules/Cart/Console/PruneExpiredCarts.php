<?php

declare(strict_types=1);

namespace Modules\Cart\Console;

use Illuminate\Console\Command;
use Modules\Cart\Infrastructure\Services\CartManager;

/**
 * Hapus keranjang tamu yang lewat 30 hari tanpa perubahan (FSD §9, PruneCartsAndLogs).
 */
final class PruneExpiredCarts extends Command
{
    protected $signature = 'cart:prune-expired';

    protected $description = 'Hapus keranjang tamu yang sudah kedaluwarsa';

    public function handle(CartManager $carts): int
    {
        $this->info($carts->pruneExpiredGuestCarts().' keranjang tamu dihapus.');

        return self::SUCCESS;
    }
}
