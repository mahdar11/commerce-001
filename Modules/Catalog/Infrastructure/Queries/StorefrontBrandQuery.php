<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Modules\Catalog\Infrastructure\Models\Brand;

/** Brand untuk halaman /b/{slug}. */
final class StorefrontBrandQuery
{
    public function __construct(private readonly AdminBrandQuery $brands) {}

    /** @return array{id: int, name: string, slug: string, logo_url: string|null}|null */
    public function find(string $slug): ?array
    {
        $brand = Brand::query()->where('slug', $slug)->first();

        return $brand === null ? null : $this->brands->forEdit($brand);
    }
}
