<?php

declare(strict_types=1);

namespace Modules\Catalog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;

/**
 * Baris foto tanpa file nyata; untuk test yang hanya butuh keberadaan foto.
 *
 * @extends Factory<ProductImage>
 */
final class ProductImageFactory extends Factory
{
    protected $model = ProductImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'path' => 'products/test/'.strtolower((string) Str::ulid()).'.webp',
            'alt' => 'Foto produk',
            'sort_order' => 1,
        ];
    }
}
