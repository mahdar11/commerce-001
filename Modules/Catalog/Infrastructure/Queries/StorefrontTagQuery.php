<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Modules\Catalog\Infrastructure\Models\Tag;

/** Tag untuk halaman /t/{slug}. */
final class StorefrontTagQuery
{
    /** @return array{id: int, name: string, slug: string}|null */
    public function find(string $slug): ?array
    {
        $tag = Tag::query()->where('slug', $slug)->first(['id', 'name', 'slug']);

        return $tag === null ? null : ['id' => $tag->id, 'name' => $tag->name, 'slug' => $tag->slug];
    }
}
