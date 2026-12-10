<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Modules\Catalog\Domain\Contracts\PriceLine;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\UnitPrice;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\VariantGroupPrice;
use Modules\Customer\Domain\Contracts\PriceGroups;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Harga retail dari product_variants.price; untuk reseller, tier variant_group_prices dengan
 * min_qty terbesar yang ≤ jumlah per produk (FSD §12). Tanpa tier yang cocok, atau bila tier
 * lebih mahal dari retail (retail turun setelah tier diatur), harga retail yang dipakai.
 */
final class TieredPriceResolver implements PriceResolver
{
    public function __construct(private readonly PriceGroups $groups) {}

    public function unitPrices(array $lines, ?int $customerId): array
    {
        if ($lines === []) {
            return [];
        }

        $ids = array_values(array_unique(array_map(fn (PriceLine $line) => $line->variantId, $lines)));
        $variants = ProductVariant::withTrashed()->whereIn('id', $ids)->get(['id', 'product_id', 'price'])->keyBy('id');

        $retailCode = $this->groups->default()->code;
        $group = $this->groups->forCustomer($customerId);
        $tiers = $group->isDefault ? collect() : VariantGroupPrice::query()
            ->where('customer_group_id', $group->id)
            ->whereIn('variant_id', $variants->keys()->all())
            ->orderByDesc('min_qty')
            ->get(['variant_id', 'min_qty', 'price'])
            ->groupBy('variant_id');

        $qtyPerProduct = [];
        foreach ($lines as $line) {
            $productId = $variants->get($line->variantId)?->product_id;
            if ($productId !== null) {
                $qtyPerProduct[$productId] = ($qtyPerProduct[$productId] ?? 0) + $line->qty;
            }
        }

        $prices = [];
        foreach ($variants as $variant) {
            $qty = $qtyPerProduct[$variant->product_id] ?? 0;
            $tier = $tiers->get($variant->id)?->first(fn (VariantGroupPrice $tier) => $tier->min_qty <= $qty);

            $prices[$variant->id] = $tier !== null && $tier->price <= $variant->price
                ? new UnitPrice(Money::of($tier->price), $group->code)
                : new UnitPrice(Money::of($variant->price), $retailCode);
        }

        return $prices;
    }
}
