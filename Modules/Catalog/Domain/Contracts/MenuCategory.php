<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

final readonly class MenuCategory
{
    /** @param list<MenuCategory> $children */
    public function __construct(
        public string $name,
        public string $slug,
        public array $children = [],
    ) {}

    /** @return array{name: string, slug: string, children: list<array{name: string, slug: string}>} */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'children' => array_map(fn (self $child) => ['name' => $child->name, 'slug' => $child->slug], $this->children),
        ];
    }
}
