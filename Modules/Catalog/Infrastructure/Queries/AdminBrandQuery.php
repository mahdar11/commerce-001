<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Modules\Catalog\Infrastructure\Models\Brand;
use Modules\Catalog\Infrastructure\Models\Product;

/** Read model brand untuk panel admin dan form produk. */
final class AdminBrandQuery
{
    public function __construct(
        private readonly FilesystemManager $storage,
        private readonly Config $config,
    ) {}

    /** @return list<array{id: int, name: string, slug: string, logo_url: string|null, products_count: int}> */
    public function all(): array
    {
        $counts = Product::withTrashed()
            ->whereNotNull('brand_id')
            ->selectRaw('brand_id, count(*) as total')
            ->groupBy('brand_id')
            ->pluck('total', 'brand_id');

        return array_values(Brand::query()->orderByRaw('lower(name)')->get()->map(fn (Brand $brand) => [
            ...$this->forEdit($brand),
            'products_count' => (int) ($counts[$brand->id] ?? 0),
        ])->all());
    }

    /** @return array{id: int, name: string, slug: string, logo_url: string|null} */
    public function forEdit(Brand $brand): array
    {
        return [
            'id' => $brand->id,
            'name' => $brand->name,
            'slug' => $brand->slug,
            'logo_url' => $this->logoUrl($brand->logo_path),
        ];
    }

    /** @return list<array{id: int, name: string}> */
    public function options(): array
    {
        return array_values(Brand::query()->orderByRaw('lower(name)')->get(['id', 'name'])
            ->map(fn (Brand $brand) => ['id' => $brand->id, 'name' => $brand->name])
            ->all());
    }

    public function logoUrl(?string $path): ?string
    {
        return $path === null ? null : $this->storage->disk((string) $this->config->get('catalog.images.disk'))->url($path);
    }
}
