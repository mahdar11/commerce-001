<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Application\Data\CategoryData;
use Modules\Catalog\Domain\Exceptions\InvalidCategoryChange;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;

/**
 * Tambah, ubah, dan hapus kategori dengan menjaga pohonnya tetap tanpa putaran.
 *
 * Pemindahan induk mengunci semua baris kategori: tanpa kunci, dua admin yang memindah A ke bawah B
 * dan B ke bawah A secara bersamaan sama-sama lolos pemeriksaan dan menghasilkan putaran.
 * Tabelnya kecil (puluhan baris), jadi kunci ini murah.
 */
final class CategoryEditor
{
    /** SQLSTATE PostgreSQL: foreign_key_violation dan restrict_violation (dipakai PostgreSQL 18 ke atas). */
    private const STILL_REFERENCED = ['23503', '23001'];

    public function __construct(private readonly CachedCategoryMenu $menu) {}

    public function create(CategoryData $data): Category
    {
        // Kategori baru belum punya anak, jadi induk mana pun tidak membuat putaran.
        $category = Category::create($data->toAttributes());
        $this->menu->forget();

        return $category;
    }

    public function update(Category $category, CategoryData $data): Category
    {
        DB::transaction(function () use ($category, $data): void {
            if ($data->parentId !== $category->parent_id && $data->parentId !== null) {
                Category::query()->lockForUpdate()->pluck('id');

                if (in_array($data->parentId, $this->subtreeIds($category->id), true)) {
                    throw InvalidCategoryChange::parentLoop();
                }
            }

            $category->update($data->toAttributes());
        });
        $this->menu->forget();

        return $category;
    }

    public function delete(Category $category): void
    {
        try {
            DB::transaction(function () use ($category): void {
                Category::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

                if (Category::query()->where('parent_id', $category->id)->exists()) {
                    throw InvalidCategoryChange::hasChildren();
                }

                // Produk yang diarsipkan (soft delete) tetap merujuk kategori lewat FK.
                $products = Product::withTrashed()->where('category_id', $category->id)->count();

                if ($products > 0) {
                    throw InvalidCategoryChange::hasProducts($products);
                }

                $category->delete();
            });
        } catch (QueryException $e) {
            throw in_array($e->getCode(), self::STILL_REFERENCED, true) ? InvalidCategoryChange::inUse() : $e;
        }

        $this->menu->forget();
    }

    /**
     * Id kategori beserta semua keturunannya.
     *
     * @return list<int>
     */
    public function subtreeIds(int $categoryId): array
    {
        $rows = DB::select(<<<'SQL'
            WITH RECURSIVE subtree AS (
                SELECT id FROM categories WHERE id = ?
                UNION ALL
                SELECT c.id FROM categories c JOIN subtree s ON c.parent_id = s.id
            ) CYCLE id SET is_cycle USING visited
            SELECT id FROM subtree WHERE NOT is_cycle
            SQL, [$categoryId]);

        return array_values(collect($rows)->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
    }
}
