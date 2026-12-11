<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Audit\Domain\Contracts\AuditTrail;
use Modules\Catalog\Domain\Exceptions\InvalidGroupPrice;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\VariantGroupPrice;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Mengganti tier harga satu grup (reseller) pada varian terpilih (FSD §12).
 */
final class GroupPriceEditor
{
    public function __construct(private readonly AuditTrail $audit) {}

    /**
     * @param  list<int>  $variantIds
     * @param  list<array{min_qty: int, price: int}>  $tiers  kosong = hapus harga grup, kembali ke retail
     */
    public function replace(Product $product, int $groupId, array $variantIds, array $tiers): void
    {
        DB::transaction(function () use ($product, $groupId, $variantIds, $tiers): void {
            // Kunci varian agar harga retail tidak berubah di tengah pengecekan harga ≤ retail.
            $variants = ProductVariant::query()
                ->where('product_id', $product->id)
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'sku', 'price']);

            if ($variants->count() !== count($variantIds)) {
                throw InvalidGroupPrice::foreignVariants();
            }

            foreach ($variants as $variant) {
                foreach ($tiers as $tier) {
                    if ($tier['price'] > $variant->price) {
                        throw InvalidGroupPrice::aboveRetail(Money::of($tier['price']), $variant->sku, Money::of($variant->price));
                    }
                }
            }

            $before = VariantGroupPrice::query()
                ->where('customer_group_id', $groupId)
                ->whereIn('variant_id', $variantIds)
                ->orderBy('min_qty')
                ->get(['variant_id', 'min_qty', 'price'])
                ->groupBy('variant_id');

            VariantGroupPrice::query()
                ->where('customer_group_id', $groupId)
                ->whereIn('variant_id', $variantIds)
                ->delete();

            $now = now();
            $rows = [];
            foreach ($variants as $variant) {
                foreach ($tiers as $tier) {
                    $rows[] = [
                        'variant_id' => $variant->id,
                        'customer_group_id' => $groupId,
                        'min_qty' => $tier['min_qty'],
                        'price' => $tier['price'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if ($rows !== []) {
                VariantGroupPrice::query()->insert($rows);
            }

            $after = array_map(fn (array $tier) => ['min_qty' => $tier['min_qty'], 'price' => $tier['price']], $this->sorted($tiers));
            foreach ($variants as $variant) {
                $old = array_values(($before->get($variant->id) ?? collect())
                    ->map(fn (VariantGroupPrice $tier) => ['min_qty' => $tier->min_qty, 'price' => $tier->price])
                    ->all());
                $this->audit->change('variant', $variant->id, $variant->sku, ['reseller_tiers' => [$old, $after]]);
            }
        });
    }

    /**
     * @param  list<array{min_qty: int, price: int}>  $tiers
     * @return list<array{min_qty: int, price: int}>
     */
    private function sorted(array $tiers): array
    {
        usort($tiers, fn (array $a, array $b) => $a['min_qty'] <=> $b['min_qty']);

        return $tiers;
    }
}
