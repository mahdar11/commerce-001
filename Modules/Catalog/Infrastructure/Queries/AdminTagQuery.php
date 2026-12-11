<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Modules\Catalog\Infrastructure\Models\Tag;

/** Read model tag untuk panel admin dan form produk. */
final class AdminTagQuery
{
    /** @return list<array{id: int, name: string, slug: string, show_badge: bool, home_position: int|null, products_count: int}> */
    public function all(): array
    {
        return array_values(Tag::query()->withCount('products')->orderByRaw('lower(name)')->get()->map(fn (Tag $tag) => [
            ...$this->forEdit($tag),
            'products_count' => (int) $tag->getAttribute('products_count'),
        ])->all());
    }

    /** @return array{id: int, name: string, slug: string, show_badge: bool, home_position: int|null} */
    public function forEdit(Tag $tag): array
    {
        return ['id' => $tag->id, 'name' => $tag->name, 'slug' => $tag->slug, 'show_badge' => $tag->show_badge, 'home_position' => $tag->home_position];
    }

    /** @return list<array{id: int, name: string}> */
    public function options(): array
    {
        return array_values(Tag::query()->orderByRaw('lower(name)')->get(['id', 'name'])
            ->map(fn (Tag $tag) => ['id' => $tag->id, 'name' => $tag->name])
            ->all());
    }
}
