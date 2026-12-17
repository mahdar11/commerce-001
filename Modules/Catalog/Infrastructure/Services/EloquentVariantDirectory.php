<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Catalog\Domain\Contracts\VariantSnapshot;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Domain\Services\VariantMatrix;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;

final class EloquentVariantDirectory implements VariantDirectory
{
    public function __construct(
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    public function find(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $variants = ProductVariant::withTrashed()
            ->whereIn('id', $variantIds)
            ->with([
                'product' => fn ($q) => $q->withTrashed(),
                'attributeValues.attribute',
            ])
            ->get();

        $productIds = $variants->pluck('product_id')->unique()->values()->all();
        // Foto utama per produk, dengan foto khusus varian bila ada.
        $images = ProductImage::query()->whereIn('product_id', $productIds)->orderBy('sort_order')->orderBy('id')->get();
        $disk = $this->storage->disk((string) $this->config->get('catalog.images.disk'));

        $snapshots = [];

        foreach ($variants as $variant) {
            $product = $variant->product;
            if ($product === null) {
                continue;
            }
            $image = $images->first(fn (ProductImage $i) => $i->variant_id === $variant->id)
                ?? $images->first(fn (ProductImage $i) => $i->product_id === $variant->product_id && $i->variant_id === null)
                ?? $images->first(fn (ProductImage $i) => $i->product_id === $variant->product_id);

            $snapshots[$variant->id] = new VariantSnapshot(
                variantId: $variant->id,
                productId: $variant->product_id,
                sku: $variant->sku,
                productName: $product->name,
                productSlug: $product->slug,
                label: $variant->attributeValues
                    ->sort(fn (AttributeValue $a, AttributeValue $b) => VariantMatrix::compareAttributes($a->attribute->code, $b->attribute->code))
                    ->map(fn (AttributeValue $value) => $value->label)
                    ->implode(' / '),
                weightG: $variant->weight_g,
                purchasable: $variant->status === 'active'
                    && ! $variant->trashed()
                    && ! $product->trashed()
                    && $product->status === ProductStatus::Active->value,
                imageUrl: $image === null ? null : $disk->url($image->smallPath()),
            );
        }

        return $snapshots;
    }

    public function idsMatching(string $term, int $limit = 500): array
    {
        $like = '%'.addcslashes(trim($term), '%_\\').'%';

        return array_values(ProductVariant::query()
            ->where(fn ($q) => $q
                ->where('sku', 'ilike', $like)
                ->orWhereIn('product_id', fn ($products) => $products->select('id')->from('products')->where('name', 'ilike', $like)))
            ->orderByDesc('id')
            ->limit($limit)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }
}
