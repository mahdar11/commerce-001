<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Modules\Catalog\Domain\Contracts\CategoryMenu;
use Modules\Catalog\Domain\Contracts\MenuCategory;
use Modules\Catalog\Infrastructure\Models\Category;

/**
 * Menu dibaca di setiap halaman toko, jadi disimpan di cache. CategoryEditor menghapusnya
 * setiap kali kategori berubah; TTL hanya jaring pengaman.
 */
final class CachedCategoryMenu implements CategoryMenu
{
    private const KEY = 'catalog:category-menu';

    private const TTL_SECONDS = 3600;

    public function __construct(private readonly Cache $cache) {}

    public function tree(): array
    {
        /** @var list<array{name: string, slug: string, children: list<array{name: string, slug: string}>}> $rows */
        $rows = $this->cache->remember(self::KEY, self::TTL_SECONDS, fn () => $this->load());

        return array_map(fn (array $row) => new MenuCategory(
            $row['name'],
            $row['slug'],
            array_map(fn (array $child) => new MenuCategory($child['name'], $child['slug']), $row['children']),
        ), $rows);
    }

    public function forget(): void
    {
        $this->cache->forget(self::KEY);
    }

    /** @return list<array{name: string, slug: string, children: list<array{name: string, slug: string}>}> */
    private function load(): array
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug']);

        $children = $categories->whereNotNull('parent_id')->groupBy('parent_id');

        return array_values($categories
            ->whereNull('parent_id')
            ->map(fn (Category $category) => [
                'name' => $category->name,
                'slug' => $category->slug,
                'children' => array_values(($children->get($category->id) ?? collect())
                    ->map(fn (Category $child) => ['name' => $child->name, 'slug' => $child->slug])
                    ->all()),
            ])
            ->all());
    }
}
