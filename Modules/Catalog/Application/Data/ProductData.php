<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Data;

/**
 * Isian produk dari form admin. Status tidak termasuk: produk baru selalu draft,
 * dan perubahan status hanya lewat aksi aktivasi.
 */
final readonly class ProductData
{
    public function __construct(
        public string $name,
        public string $code,
        public string $slug,
        public ?int $categoryId,
        public ?int $sizeChartId,
        public ?int $brandId = null,
        /** @var list<int>|null null = tag tidak dikirim form, biarkan apa adanya */
        public ?array $tagIds = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'slug' => $this->slug,
            'category_id' => $this->categoryId,
            'brand_id' => $this->brandId,
            'size_chart_id' => $this->sizeChartId,
        ];
    }
}
