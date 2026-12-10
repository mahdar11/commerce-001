<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

/**
 * Data varian untuk modul lain (Cart, Checkout). Harga sengaja tidak ada di sini:
 * harga hanya dari PriceResolver (aturan 2 di CLAUDE.md).
 */
final readonly class VariantSnapshot
{
    public function __construct(
        public int $variantId,
        public int $productId,
        public string $sku,
        public string $productName,
        public string $productSlug,
        public string $label,
        public int $weightG,
        /** Varian aktif, tidak dihapus, dan produknya aktif. */
        public bool $purchasable,
        public ?string $imageUrl,
    ) {}
}
