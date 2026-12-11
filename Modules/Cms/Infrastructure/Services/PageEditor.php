<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Services;

use Modules\Cms\Domain\Contracts\PageLinks;
use Modules\Cms\Domain\Exceptions\PageRequired;
use Modules\Cms\Infrastructure\Models\Page;

final class PageEditor
{
    public function __construct(private readonly PageLinks $links) {}

    /** @param array{slug: string, title: string, body: string, meta_title: string|null, meta_description: string|null, is_published: bool} $data */
    public function create(array $data): Page
    {
        $page = Page::query()->create($data);
        $this->links->forget();

        return $page;
    }

    /** @param array{slug: string, title: string, body: string, meta_title: string|null, meta_description: string|null, is_published: bool} $data */
    public function update(Page $page, array $data): Page
    {
        $page->update($data);
        $this->links->forget();

        return $page;
    }

    public function delete(Page $page): void
    {
        if ($page->isRequired()) {
            throw PageRequired::cannotDelete();
        }

        $page->delete();
        $this->links->forget();
    }
}
