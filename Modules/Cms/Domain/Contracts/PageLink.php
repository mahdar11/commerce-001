<?php

declare(strict_types=1);

namespace Modules\Cms\Domain\Contracts;

final readonly class PageLink
{
    public function __construct(public string $slug, public string $title) {}

    /** @return array{slug: string, title: string} */
    public function toArray(): array
    {
        return ['slug' => $this->slug, 'title' => $this->title];
    }
}
