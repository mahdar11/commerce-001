<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Data;

/**
 * Isian kategori dari form admin.
 */
final readonly class CategoryData
{
    public function __construct(
        public string $name,
        public string $slug,
        public ?int $parentId,
        public string $gender,
        public int $sortOrder,
        public bool $isActive,
        public bool $requiresSizeChart,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'parent_id' => $this->parentId,
            'gender' => $this->gender,
            'sort_order' => $this->sortOrder,
            'is_active' => $this->isActive,
            'requires_size_chart' => $this->requiresSizeChart,
        ];
    }
}
