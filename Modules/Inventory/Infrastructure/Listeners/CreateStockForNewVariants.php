<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Listeners;

use Modules\Catalog\Domain\Events\VariantsGenerated;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

/**
 * Setiap SKU baru mendapat baris stok kosong (on_hand 0). Stok awal diisi lewat mutasi `in`.
 * Idempoten: baris yang sudah ada dibiarkan.
 */
final class CreateStockForNewVariants
{
    public function handle(VariantsGenerated $event): void
    {
        InventoryStock::query()->insertOrIgnore(array_map(
            fn (int $variantId) => ['variant_id' => $variantId, 'on_hand' => 0, 'reserved' => 0],
            $event->variantIds,
        ));
    }
}
