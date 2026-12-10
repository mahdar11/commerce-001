<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\SizeChart;

/**
 * Read model untuk halaman produk di panel admin.
 *
 * @phpstan-type AdminProductRow array{id: int, name: string, code: string|null, status: string, status_label: string, category: string|null, variants_count: int}
 */
final class AdminProductQuery
{
    private const PER_PAGE = 20;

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
}
