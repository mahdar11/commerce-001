<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Modules\Cms\Domain\Contracts\PageLink;
use Modules\Cms\Domain\Contracts\PageLinks;
use Modules\Cms\Infrastructure\Models\Page;

/** Dibaca di setiap halaman toko (shared prop), jadi disimpan di cache sampai ada perubahan. */
final class CachedPageLinks implements PageLinks
{
    private const KEY = 'cms:page-links';

    private const TTL_SECONDS = 86_400;

    public function __construct(private readonly Cache $cache) {}

    public function published(): array
    {
        /** @var list<array{slug: string, title: string}> $rows */
        $rows = $this->cache->remember(self::KEY, self::TTL_SECONDS, fn () => array_values(Page::query()
            ->where('is_published', true)
            ->orderBy('title')
            ->get(['slug', 'title'])
            ->map(fn (Page $page) => ['slug' => $page->slug, 'title' => $page->title])
            ->all()));

        return array_map(fn (array $row) => new PageLink($row['slug'], $row['title']), $rows);
    }

    public function forget(): void
    {
        $this->cache->forget(self::KEY);
    }
}
