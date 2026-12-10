<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;

/**
 * Read model pohon kategori untuk panel admin.
 *
 * @phpstan-type CategoryRow array{id: int, name: string, slug: string, label: string, depth: int, parent_id: int|null, gender: string, sort_order: int, is_active: bool, requires_size_chart: bool, products_count: int}
 */
final class AdminCategoryQuery
{
    /**
     * Semua kategori dalam urutan pohon (induk lalu anak-anaknya), urut sort_order lalu nama.
     *
     * @param  list<int>  $exceptIds  kategori yang dilewati beserta keturunannya
     * @return list<CategoryRow>
     */
    public function tree(array $exceptIds = []): array
    {
        $counts = Product::withTrashed()
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->selectRaw('category_id, count(*) as n')
            ->pluck('n', 'category_id');

        // Kunci 0 = akar (id kategori dimulai dari 1).
        $children = [];
        foreach (Category::query()->orderBy('sort_order')->orderBy('name')->get() as $category) {
            $children[$category->parent_id ?? 0][] = $category;
        }

        $rows = [];
        $walk = function (int $parentKey, int $depth, array $seen) use (&$walk, $children, $counts, $exceptIds, &$rows): void {
            foreach ($children[$parentKey] ?? [] as $category) {
                // $seen menahan pohon yang berputar (data lama) agar tidak berulang tanpa akhir.
                if (isset($seen[$category->id]) || in_array($category->id, $exceptIds, true)) {
                    continue;
                }

                $rows[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'label' => str_repeat('— ', $depth).$category->name,
                    'depth' => $depth,
                    'parent_id' => $category->parent_id,
                    'gender' => $category->gender,
                    'sort_order' => $category->sort_order,
                    'is_active' => $category->is_active,
                    'requires_size_chart' => $category->requires_size_chart,
                    'products_count' => (int) ($counts[$category->id] ?? 0),
                ];
                $walk($category->id, $depth + 1, $seen + [$category->id => true]);
            }
        };
        $walk(0, 0, []);

        return $rows;
    }

    /**
     * Pilihan induk untuk form: tanpa kategori itu sendiri dan keturunannya.
     *
     * @return list<array{id: int, label: string}>
     */
    public function parentOptions(?Category $editing = null): array
    {
        return array_map(
            fn (array $row) => ['id' => $row['id'], 'label' => $row['label']],
            $this->tree($editing === null ? [] : [$editing->id]),
        );
    }
}
