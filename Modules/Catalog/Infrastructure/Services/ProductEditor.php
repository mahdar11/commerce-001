<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Modules\Catalog\Application\Data\ProductData;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Infrastructure\Models\Product;

final class ProductEditor
{
    public function create(ProductData $data): Product
    {
        return Product::create([...$data->toAttributes(), 'status' => ProductStatus::Draft->value]);
    }

    public function update(Product $product, ProductData $data): Product
    {
        $product->update($data->toAttributes());

        return $product;
    }
}
