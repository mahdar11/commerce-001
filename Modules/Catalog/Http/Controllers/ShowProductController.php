<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Infrastructure\Models\Product;

final class ShowProductController
{
    public function __invoke(string $slug): Response
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', ProductStatus::Active->value)
            ->first();

        if ($product === null) {
            abort(404);
        }

        return Inertia::render('Catalog/Product/Show', [
            'product' => [
                'name' => $product->name,
                'slug' => $product->slug,
            ],
        ]);
    }
}
