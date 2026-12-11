<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Infrastructure\Models\Tag;

/**
 * Tambah, ubah, dan hapus tag (FR-04). Berbeda dengan brand, tag yang masih dipakai boleh dihapus:
 * tag musiman seperti "Lebaran" memang sementara, dan produknya tetap ada (product_tag cascade).
 */
final class TagEditor
{
    /** @param array{name: string, slug: string, show_badge: bool, home_position: int|null} $data */
    public function create(array $data): Tag
    {
        return Tag::create($data);
    }

    /** @param array{name: string, slug: string, show_badge: bool, home_position: int|null} $data */
    public function update(Tag $tag, array $data): Tag
    {
        $tag->update($data);

        return $tag;
    }

    /** @return int jumlah produk yang kehilangan tag ini */
    public function delete(Tag $tag): int
    {
        return DB::transaction(function () use ($tag): int {
            Tag::query()->whereKey($tag->id)->lockForUpdate()->firstOrFail();
            $products = $tag->products()->count();
            $tag->delete();

            return $products;
        });
    }
}
