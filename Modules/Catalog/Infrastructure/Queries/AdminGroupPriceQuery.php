<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\VariantGroupPrice;

final class AdminGroupPriceQuery
{
    public function __construct(private readonly AdminProductQuery $products) {}

    /**
     * Varian produk beserta tier harga grupnya, untuk halaman harga reseller.
     *
     * @return list<array{id: int, sku: string, label: string, price: int, status: string, tiers: list<array{min_qty: int, price: int}>}>
     */
    public function variantsFor(Product $product, int $groupId): array
    {
        $variants = $this->products->variantsFor($product);

        $tiers = VariantGroupPrice::query()
            ->where('customer_group_id', $groupId)
            ->whereIn('variant_id', array_column($variants, 'id'))
            ->orderBy('min_qty')
            ->get(['variant_id', 'min_qty', 'price'])
            ->groupBy('variant_id');

        return array_map(fn (array $variant) => [
            'id' => $variant['id'],
            'sku' => $variant['sku'],
            'label' => $variant['label'],
            'price' => $variant['price'],
            'status' => $variant['status'],
            'tiers' => array_values(($tiers->get($variant['id']) ?? collect())
                ->map(fn (VariantGroupPrice $tier) => ['min_qty' => $tier->min_qty, 'price' => $tier->price])
                ->all()),
        ], $variants);
    }
}
