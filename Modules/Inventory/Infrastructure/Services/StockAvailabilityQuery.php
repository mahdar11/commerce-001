<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Services;

use Modules\Inventory\Domain\Contracts\StockAvailability;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

final class StockAvailabilityQuery implements StockAvailability
{
    public function availableFor(array $variantIds): array
    {
        $available = array_fill_keys($variantIds, 0);

        foreach (InventoryStock::query()->whereIn('variant_id', $variantIds)->get(['variant_id', 'on_hand', 'reserved']) as $stock) {
            $available[$stock->variant_id] = max(0, $stock->on_hand - $stock->reserved);
        }

        return $available;
    }
}
