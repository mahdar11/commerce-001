<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Application\Data\ProductData;
use Modules\Catalog\Domain\Enums\ProductStatus;
use Modules\Catalog\Infrastructure\Models\Product;

final class ProductEditor
{
    public function create(ProductData $data): Product
    {
        return DB::transaction(function () use ($data): Product {
            $product = Product::create([...$data->toAttributes(), 'status' => ProductStatus::Draft->value]);
            $this->syncTags($product, $data);

            return $product;
        });
    }

    public function update(Product $product, ProductData $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $product->update($data->toAttributes());
            $this->syncTags($product, $data);

            return $product;
        });
    }

    private function syncTags(Product $product, ProductData $data): void
    {
        if ($data->tagIds !== null) {
            $product->tags()->sync($data->tagIds);
        }
    }
}
