<?php

declare(strict_types=1);

use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

/** Varian aktif dari produk aktif dengan stok tersedia $available. */
function sellableVariant(int $available = 20, int $price = 150_000, array $product = []): ProductVariant
{
    $variant = ProductVariant::factory()
        ->for(Product::factory()->create(['status' => 'active', ...$product]))
        ->create(['price' => $price, 'weight_g' => 500, 'status' => 'active']);
    InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => $available, 'reserved' => 0]);

    return $variant;
}
