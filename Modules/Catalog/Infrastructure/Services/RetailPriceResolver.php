<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Modules\Catalog\Domain\Contracts\PriceLine;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Harga retail dari product_variants.price. Harga reseller bertingkat (variant_group_prices,
 * FR-21) menggantikan binding ini saat modul reseller dibangun; pemanggil tidak berubah.
 */
final class RetailPriceResolver implements PriceResolver
{
    public function unitPrices(array $lines, ?int $customerId): array
    {
        if ($lines === []) {
            return [];
        }

        $ids = array_values(array_unique(array_map(fn (PriceLine $line) => $line->variantId, $lines)));

        $prices = [];
        foreach (ProductVariant::withTrashed()->whereIn('id', $ids)->get(['id', 'price']) as $variant) {
            $prices[$variant->id] = Money::of($variant->price);
        }

        return $prices;
    }
}
