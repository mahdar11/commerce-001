<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Database\Factories\ProductImageFactory;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $variant_id
 * @property string $path
 * @property string|null $thumb_path
 * @property string $alt
 * @property int $sort_order
 */
final class ProductImage extends Model
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory;

    protected $table = 'product_images';

    /** @var list<string> */
    protected $fillable = ['product_id', 'variant_id', 'path', 'thumb_path', 'alt', 'sort_order'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** Foto untuk tampilan kecil (kartu, keranjang, daftar); foto penuh bila versi kecilnya belum dibuat. */
    public function smallPath(): string
    {
        return $this->thumb_path ?? $this->path;
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected static function newFactory(): ProductImageFactory
    {
        return ProductImageFactory::new();
    }
}
