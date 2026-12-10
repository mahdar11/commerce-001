<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Filesystem\FilesystemManager;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Domain\Services\VariantMatrix;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\SizeChart;

/**
 * Read model untuk halaman produk di panel admin.
 *
 * @phpstan-type AdminProductRow array{id: int, name: string, code: string|null, status: string, status_label: string, category: string|null, variants_count: int}
 */
final class AdminProductQuery
{
    private const PER_PAGE = 20;

    public function __construct(
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /**
     * @return LengthAwarePaginator<int, AdminProductRow>
     */
    public function paginate(string $search): LengthAwarePaginator
    {
        $query = Product::query()
            ->with('category:id,name')
            ->withCount('variants')
            ->latest('id');

        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->whereLike('name', $pattern)->orWhereLike('code', $pattern));
        }

        return $query->paginate(self::PER_PAGE)->withQueryString()->through(fn (Product $product) => [
            'id' => $product->id,
            'name' => $product->name,
            'code' => $product->code,
            'status' => $product->status,
            'status_label' => ProductStatus::from($product->status)->label(),
            'category' => $product->category?->name,
            'variants_count' => (int) $product->getAttribute('variants_count'),
        ]);
    }

    /**
     * Pilihan kategori (berindentasi sesuai kedalaman pohon) dan size chart untuk form produk.
     *
     * @return array{categories: list<array{id: int, label: string}>, size_charts: list<array{id: int, name: string}>}
     */
    public function formOptions(): array
    {
        // Kunci 0 = akar (id kategori dimulai dari 1).
        $children = [];
        foreach (Category::query()->orderBy('sort_order')->orderBy('name')->get() as $category) {
            $children[$category->parent_id ?? 0][] = $category;
        }
        $categories = [];

        $walk = function (?int $parentId, int $depth, array $seen) use (&$walk, $children, &$categories): void {
            foreach ($children[$parentId ?? 0] ?? [] as $category) {
                if (isset($seen[$category->id])) {
                    continue;
                }

                $categories[] = ['id' => $category->id, 'label' => str_repeat('— ', $depth).$category->name];
                $walk($category->id, $depth + 1, $seen + [$category->id => true]);
            }
        };
        $walk(null, 0, []);

        return [
            'categories' => $categories,
            'size_charts' => array_values(SizeChart::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (SizeChart $chart) => ['id' => $chart->id, 'name' => $chart->name])
                ->all()),
        ];
    }

    /**
     * Varian produk untuk tabel di halaman ubah; label mengikuti urutan SKU (warna / ukuran / lainnya).
     *
     * @return list<array{id: int, sku: string, label: string, price: int, compare_at_price: int|null, weight_g: int, status: string}>
     */
    public function variantsFor(Product $product): array
    {
        $variants = ProductVariant::query()
            ->where('product_id', $product->id)
            ->with('attributeValues.attribute')
            ->orderBy('id')
            ->get();

        return array_values($variants->map(fn (ProductVariant $variant) => [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'label' => $variant->attributeValues
                ->sort(fn (AttributeValue $a, AttributeValue $b) => VariantMatrix::compareAttributes($a->attribute->code, $b->attribute->code))
                ->map(fn (AttributeValue $value) => $value->label)
                ->implode(' / '),
            'price' => $variant->price,
            'compare_at_price' => $variant->compare_at_price,
            'weight_g' => $variant->weight_g,
            'status' => $variant->status,
        ])->all());
    }

    /**
     * Atribut dan nilainya untuk generator varian, urut warna, ukuran, lalu lainnya.
     *
     * @return list<array{id: int, code: string, name: string, values: list<array{id: int, value: string, label: string}>}>
     */
    public function attributeOptions(): array
    {
        $attributes = Attribute::query()
            ->with(['values' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->get()
            ->sort(fn (Attribute $a, Attribute $b) => VariantMatrix::compareAttributes($a->code, $b->code));

        return array_values($attributes->map(fn (Attribute $attribute) => [
            'id' => $attribute->id,
            'code' => $attribute->code,
            'name' => $attribute->name,
            'values' => array_values($attribute->values->map(fn (AttributeValue $value) => [
                'id' => $value->id,
                'value' => $value->value,
                'label' => $value->label,
            ])->all()),
        ])->all());
    }

    /**
     * Foto produk sesuai urutan tampil di toko.
     *
     * @return list<array{id: int, url: string, alt: string, variant_id: int|null}>
     */
    public function imagesFor(Product $product): array
    {
        $disk = $this->storage->disk((string) $this->config->get('catalog.images.disk'));

        return array_values(ProductImage::query()
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (ProductImage $image) => [
                'id' => $image->id,
                'url' => $disk->url($image->path),
                'alt' => $image->alt,
                'variant_id' => $image->variant_id,
            ])
            ->all());
    }
}
