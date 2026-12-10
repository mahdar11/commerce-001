<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Modules\Catalog\Domain\Contracts\PriceLine;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\PriceTable;
use Modules\Catalog\Domain\Contracts\PriceTier;
use Modules\Catalog\Domain\Contracts\UnitPrice;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\VariantGroupPrice;
use Modules\Customer\Domain\Contracts\PriceGroups;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Harga retail dari product_variants.price; untuk reseller, tier variant_group_prices dengan
 * min_qty terbesar yang ≤ jumlah per produk (FSD §12). Tier yang lebih mahal dari retail
 * (retail turun setelah tier diatur) diabaikan; tanpa tier yang cocok, harga retail yang dipakai.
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
        $products = ProductVariant::withTrashed()->whereIn('id', $ids)->pluck('product_id', 'id');

        $qtyPerProduct = [];
        foreach ($lines as $line) {
            $productId = $products->get($line->variantId);
            if ($productId !== null) {
                $qtyPerProduct[$productId] = ($qtyPerProduct[$productId] ?? 0) + $line->qty;
            }
        }

        $retailCode = $this->groups->default()->code;
        $prices = [];

        foreach ($this->priceTables($ids, $customerId) as $variantId => $table) {
            $tier = $table->tierFor($qtyPerProduct[$products->get($variantId)] ?? 0);

            $prices[$variantId] = $tier === null
                ? new UnitPrice($table->retail, $retailCode)
                : new UnitPrice($tier->price, $table->priceGroup);
        }

        return $prices;
    }

    public function priceTables(array $variantIds, ?int $customerId): array
    {
        if ($variantIds === []) {
            return [];
        }

        $variants = ProductVariant::withTrashed()->whereIn('id', $variantIds)->orderBy('id')->get(['id', 'price']);

        $retailCode = $this->groups->default()->code;
        $group = $this->groups->forCustomer($customerId);
        $tiers = $group->isDefault ? collect() : VariantGroupPrice::query()
            ->where('customer_group_id', $group->id)
            ->whereIn('variant_id', $variants->modelKeys())
            ->orderBy('min_qty')
            ->get(['variant_id', 'min_qty', 'price'])
            ->groupBy('variant_id');

        $tables = [];

        foreach ($variants as $variant) {
            $own = array_values(($tiers->get($variant->id) ?? collect())
                ->filter(fn (VariantGroupPrice $tier) => $tier->price <= $variant->price)
                ->map(fn (VariantGroupPrice $tier) => new PriceTier($tier->min_qty, Money::of($tier->price)))
                ->all());

            $tables[$variant->id] = new PriceTable(Money::of($variant->price), $own, $own === [] ? $retailCode : $group->code);
        }

        return $tables;
    }
}
