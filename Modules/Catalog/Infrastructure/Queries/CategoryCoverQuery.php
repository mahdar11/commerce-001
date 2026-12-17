<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Enums\ProductStatus;

/**
 * Foto kategori di beranda. Kategori tidak punya foto sendiri: dipakai foto pertama dari produk
 * terbaru yang sedang dijual di kategori itu atau subkategori aktifnya.
 */
final class CategoryCoverQuery
{
    public function __construct(
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /**
     * @param  list<string>  $slugs
     * @return array<string, string> URL foto per slug; kategori tanpa foto produk tidak ikut
     */
    public function forCategories(array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($slugs), '?'));

        /** @var list<object{slug: string, path: string}> $rows */
        $rows = DB::select(<<<SQL
            WITH RECURSIVE subtree AS (
                SELECT id, slug FROM categories WHERE slug IN ({$placeholders}) AND is_active
                UNION ALL
                SELECT c.id, s.slug FROM categories c JOIN subtree s ON c.parent_id = s.id WHERE c.is_active
            ) CYCLE id SET is_cycle USING visited
            SELECT DISTINCT ON (s.slug) s.slug, photo.path
            FROM subtree s
            JOIN products p ON p.category_id = s.id AND p.status = ? AND p.deleted_at IS NULL
            JOIN LATERAL (
                SELECT coalesce(thumb_path, path) AS path FROM product_images WHERE product_id = p.id ORDER BY sort_order, id LIMIT 1
            ) photo ON true
            WHERE NOT s.is_cycle
              AND EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.status = 'active' AND v.deleted_at IS NULL)
            ORDER BY s.slug, coalesce(p.published_at, p.created_at) DESC, p.id DESC
            SQL, [...$slugs, ProductStatus::Active->value]);

        $disk = $this->storage->disk((string) $this->config->get('catalog.images.disk'));

        $covers = [];
        foreach ($rows as $row) {
            $covers[$row->slug] = $disk->url($row->path);
        }

        return $covers;
    }
}
