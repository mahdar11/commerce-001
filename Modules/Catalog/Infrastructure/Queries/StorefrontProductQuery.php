<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Collection;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\PriceTier;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Domain\Services\VariantMatrix;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\Tag;
use Modules\Inventory\Domain\Contracts\StockAvailability;

/**
 * Data halaman produk storefront (FR-05, FR-06): varian aktif dengan harga dari PriceResolver
 * untuk pembeli yang membuka, stok tersedia, pilihan ukuran × warna, foto, dan size chart.
 *
 * @phpstan-type StorefrontVariant array{id: int, sku: string, label: string, value_ids: list<int>, price: int, compare_at_price: int|null, available: int, tiers: list<array{min_qty: int, price: int}>}
 * @phpstan-type StorefrontOption array{code: string, name: string, type: string, values: list<array{id: int, label: string, hex_color: string|null}>}
 * @phpstan-type StorefrontProduct array{product: array{name: string, slug: string, brand: array{name: string, slug: string}|null, tags: list<array{name: string, slug: string}>}, price_group: string, max_qty: int, variants: list<StorefrontVariant>, options: list<StorefrontOption>, images: list<array{url: string, thumb_url: string, alt: string, variant_id: int|null}>, size_chart: array{name: string, unit: string, columns: list<string>, rows: list<list<string>>}|null}
 */
final class StorefrontProductQuery
{
    public function __construct(
        private readonly PriceResolver $prices,
        private readonly StockAvailability $stock,
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /** Id produk yang sedang dijual (halaman produknya terbuka); null bila tidak ada. */
    public function activeId(string $slug): ?int
    {
        $id = Product::query()->where('slug', $slug)->where('status', ProductStatus::Active->value)->value('id');

        return $id === null ? null : (int) $id;
    }

    /** Id produk apa pun statusnya (belum dihapus), mis. untuk melepasnya dari wishlist. */
    public function idForSlug(string $slug): ?int
    {
        $id = Product::query()->where('slug', $slug)->value('id');

        return $id === null ? null : (int) $id;
    }

    /** @return StorefrontProduct|null null bila produk tidak ada atau tidak aktif (AC-12) */
    public function find(string $slug, ?int $customerId): ?array
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', ProductStatus::Active->value)
            ->with(['sizeChart', 'brand', 'tags'])
            ->first();

        if ($product === null) {
            return null;
        }

        $variants = ProductVariant::query()
            ->where('product_id', $product->id)
            ->where('status', 'active')
            ->with('attributeValues.attribute')
            ->orderBy('id')
            ->get();

        $ids = array_values($variants->map(fn (ProductVariant $variant) => $variant->id)->all());
        $tables = $this->prices->priceTables($ids, $customerId);
        $available = $this->stock->availableFor($ids);

        $rows = [];
        foreach ($variants as $variant) {
            $table = $tables[$variant->id];
            $values = $this->sortedValues($variant);

            $rows[] = [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'label' => $values->map(fn (AttributeValue $value) => $value->label)->implode(' / '),
                'value_ids' => array_values($values->map(fn (AttributeValue $value) => $value->id)->all()),
                // Harga satu potong; harga akhir per jumlah tetap dihitung ulang di keranjang.
                'price' => $table->unitPriceFor(1)->amount,
                'compare_at_price' => $variant->compare_at_price,
                'available' => $available[$variant->id] ?? 0,
                'tiers' => array_map(fn (PriceTier $tier) => ['min_qty' => $tier->minQty, 'price' => $tier->price->amount], $table->tiers),
            ];
        }

        // Grup harga yang dipakai halaman: grup pembeli bila ada varian bertier, selain itu retail.
        $priceGroup = 'retail';
        foreach ($tables as $table) {
            $priceGroup = $table->priceGroup;
            if ($table->tiers !== []) {
                break;
            }
        }

        return [
            'product' => [
                'name' => $product->name,
                'slug' => $product->slug,
                'brand' => $product->brand === null ? null : ['name' => $product->brand->name, 'slug' => $product->brand->slug],
                'tags' => array_values($product->tags->map(fn (Tag $tag) => ['name' => $tag->name, 'slug' => $tag->slug])->all()),
            ],
            'price_group' => $priceGroup,
            'max_qty' => (int) $this->config->get('cart.max_qty_per_item'),
            'variants' => $rows,
            'options' => $this->options($variants),
            'images' => $this->images($product),
            'size_chart' => $product->sizeChart === null ? null : [
                'name' => $product->sizeChart->name,
                'unit' => $product->sizeChart->unit,
                'columns' => $product->sizeChart->columns,
                'rows' => $product->sizeChart->rows,
            ],
        ];
    }

    /**
     * Pilihan per atribut, hanya nilai yang dipakai varian aktif. Atribut urut seperti label
     * varian (warna, ukuran, lainnya); nilai urut sort_order.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, ProductVariant>  $variants
     * @return list<StorefrontOption>
     */
    private function options($variants): array
    {
        $values = $variants->flatMap(fn (ProductVariant $variant) => $variant->attributeValues)->unique('id');

        return array_values($values
            ->groupBy(fn (AttributeValue $value) => $value->attribute->code)
            ->sortKeysUsing(VariantMatrix::compareAttributes(...))
            ->map(function ($group) {
                $attribute = $group->firstOrFail()->attribute;

                return [
                    'code' => $attribute->code,
                    'name' => $attribute->name,
                    'type' => $attribute->type,
                    'values' => array_values($group
                        ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
                        ->map(fn (AttributeValue $value) => ['id' => $value->id, 'label' => $value->label, 'hex_color' => $value->hex_color])
                        ->all()),
                ];
            })
            ->all());
    }

    /** @return Collection<int, AttributeValue> */
    private function sortedValues(ProductVariant $variant)
    {
        return $variant->attributeValues
            ->sort(fn (AttributeValue $a, AttributeValue $b) => VariantMatrix::compareAttributes($a->attribute->code, $b->attribute->code))
            ->values();
    }

    /** @return list<array{url: string, thumb_url: string, alt: string, variant_id: int|null}> */
    private function images(Product $product): array
    {
        $disk = $this->storage->disk((string) $this->config->get('catalog.images.disk'));

        return array_values(ProductImage::query()
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (ProductImage $image) => ['url' => $disk->url($image->path), 'thumb_url' => $disk->url($image->smallPath()), 'alt' => $image->alt, 'variant_id' => $image->variant_id])
            ->all());
    }
}
