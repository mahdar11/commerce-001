<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Enums\ActivationRequirement;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Domain\Exceptions\InvalidStatusTransition;
use Modules\Catalog\Domain\Exceptions\ProductCannotBeActivated;
use Modules\Catalog\Domain\Services\ProductActivationRules;
use Modules\Catalog\Domain\ValueObjects\ProductActivationFacts;
use Modules\Catalog\Infrastructure\Models\Product;

/**
 * Mengaktifkan produk draf, atau produk nonaktif yang dijual lagi, bila semua syarat FSD bagian 2 terpenuhi.
 * Semua syarat yang belum terpenuhi dilaporkan sekaligus agar admin bisa melengkapinya.
 */
final class ProductActivator
{
    public function activate(int $productId): void
    {
        DB::transaction(function () use ($productId): void {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);
            $current = ProductStatus::from($product->status);

            if (! $current->canTransitionTo(ProductStatus::Active)) {
                throw new InvalidStatusTransition($current, ProductStatus::Active);
            }

            $missing = ProductActivationRules::missing($this->factsFor($product));

            if ($missing !== []) {
                throw new ProductCannotBeActivated($product->id, $missing);
            }

            $product->status = ProductStatus::Active->value;
            $product->published_at ??= now();
            $product->save();
        });
    }

    /**
     * Checklist untuk halaman admin: syarat yang belum terpenuhi, tanpa mengubah apa pun.
     *
     * @return list<ActivationRequirement>
     */
    public function missingFor(Product $product): array
    {
        return ProductActivationRules::missing($this->factsFor($product));
    }

    private function factsFor(Product $product): ProductActivationFacts
    {
        $category = $product->category;

        return new ProductActivationFacts(
            hasActiveVariant: $product->variants()->where('status', 'active')->exists(),
            photoCount: $product->images()->count(),
            hasCategory: $category !== null,
            // Tanpa kategori belum diketahui apakah produk ini Tas, jadi size chart tetap diminta.
            sizeChartRequired: $category?->requiresSizeChart() ?? true,
            hasSizeChart: $product->size_chart_id !== null,
        );
    }
}
