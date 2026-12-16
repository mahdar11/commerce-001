<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Listeners;

use Modules\Catalog\Domain\Events\VariantRemoved;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

/**
 * Varian yang dihapus tidak perlu baris stok lagi. Hanya baris kosong yang dibuang; riwayat
 * mutasi tetap utuh. Bila varian dipulihkan generator, CreateStockForNewVariants membuatnya lagi.
 */
final class RemoveStockForRemovedVariant
{
    public function handle(VariantRemoved $event): void
    {
        InventoryStock::query()
            ->whereKey($event->variantId)
            ->where('on_hand', 0)
            ->where('reserved', 0)
            ->delete();
    }
}
