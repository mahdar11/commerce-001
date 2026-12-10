<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Infrastructure\Models\Category;

/**
 * Kategori untuk halaman /c/{slug}: kategori hanya tampil bila ia dan semua leluhurnya aktif;
 * daftar produknya mencakup subkategori aktif (FSD §2: "kategori termasuk anak kategori").
 *
 * @phpstan-type CategoryLink array{name: string, slug: string}
 */
final class StorefrontCategoryQuery
{
    /**
     * @return array{category: CategoryLink, breadcrumbs: list<CategoryLink>, subcategories: list<CategoryLink>, ids: list<int>}|null
     */
    public function find(string $slug): ?array
    {
        /** @var list<object{id: int, name: string, slug: string, is_active: bool}> $path urut dari akar ke kategori ini */
        $path = DB::select(<<<'SQL'
            WITH RECURSIVE path AS (
                SELECT id, parent_id, name, slug, is_active, 0 AS depth FROM categories WHERE slug = ?
                UNION ALL
                SELECT c.id, c.parent_id, c.name, c.slug, c.is_active, p.depth + 1
                FROM categories c JOIN path p ON c.id = p.parent_id
            ) CYCLE id SET is_cycle USING visited
            SELECT id, name, slug, is_active FROM path WHERE NOT is_cycle ORDER BY depth DESC
            SQL, [$slug]);

        $self = array_pop($path);
        if ($self === null || array_filter([$self, ...$path], fn (object $row) => ! $row->is_active) !== []) {
            return null;
        }
        $id = $self->id;

        return [
            'category' => ['name' => $self->name, 'slug' => $self->slug],
            'breadcrumbs' => array_map(fn (object $row) => ['name' => $row->name, 'slug' => $row->slug], $path),
            'subcategories' => array_values(Category::query()
                ->where('parent_id', $id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['name', 'slug'])
                ->map(fn (Category $child) => ['name' => $child->name, 'slug' => $child->slug])
                ->all()),
            'ids' => $this->activeSubtreeIds($id),
        ];
    }

    /** @return list<int> */
    private function activeSubtreeIds(int $categoryId): array
    {
        /** @var list<object{id: int}> $rows */
        $rows = DB::select(<<<'SQL'
            WITH RECURSIVE subtree AS (
                SELECT id FROM categories WHERE id = ? AND is_active
                UNION ALL
                SELECT c.id FROM categories c JOIN subtree s ON c.parent_id = s.id WHERE c.is_active
            ) CYCLE id SET is_cycle USING visited
            SELECT id FROM subtree WHERE NOT is_cycle
            SQL, [$categoryId]);

        return array_map(fn (object $row): int => $row->id, $rows);
    }
}
