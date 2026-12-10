<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Catalog\Database\Factories\ProductVariantFactory;

/**
 * SKU: satu kombinasi ukuran × warna (FSD bagian 2).
 *
 * @property int $id
 * @property int $product_id
 * @property string $sku
 * @property int $price
 * @property int|null $compare_at_price harga coret
 * @property int $weight_g
 * @property string $status
 */
final class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'product_variants';

    /** @var list<string> */
    protected $fillable = ['product_id', 'sku', 'price', 'compare_at_price', 'weight_g', 'status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'integer', 'compare_at_price' => 'integer', 'weight_g' => 'integer'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Nilai atribut varian (ukuran, warna, ...). Pivot menyimpan attribute_id agar DB
     * menjamin satu nilai per atribut.
     *
     * @return BelongsToMany<AttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'variant_attribute_values', 'variant_id', 'attribute_value_id')
            ->withPivot('attribute_id');
    }

    protected static function newFactory(): ProductVariantFactory
    {
        return ProductVariantFactory::new();
    }
}
