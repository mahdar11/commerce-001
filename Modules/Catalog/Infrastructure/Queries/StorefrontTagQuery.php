<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Infrastructure\Models\Tag;

/** Tag untuk halaman /t/{slug} dan rak tag di beranda. */
final class StorefrontTagQuery
{
    /** @return array{id: int, name: string, slug: string}|null */
    public function find(string $slug): ?array
    {
        $tag = Tag::query()->where('slug', $slug)->first(['id', 'name', 'slug']);

        return $tag === null ? null : ['id' => $tag->id, 'name' => $tag->name, 'slug' => $tag->slug];
    }

    /**
     * Tag yang diletakkan admin di beranda dan punya produk aktif, urut home_position lalu nama.
     *
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function homeShelves(): array
    {
        return array_values(Tag::query()
            ->whereNotNull('home_position')
            ->whereExists(fn (QueryBuilder $q) => $q->selectRaw('1')
                ->from('product_tag as pt')
                ->join('products as p', 'p.id', '=', 'pt.product_id')
                ->whereColumn('pt.tag_id', 'tags.id')
                ->where('p.status', ProductStatus::Active->value)
                ->whereNull('p.deleted_at'))
            ->orderBy('home_position')
            ->orderByRaw('lower(name)')
            ->limit(Tag::HOME_SHELVES)
            ->get(['id', 'name', 'slug'])
            ->map(fn (Tag $tag) => ['id' => $tag->id, 'name' => $tag->name, 'slug' => $tag->slug])
            ->all());
    }
}
