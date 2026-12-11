<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Catalog\Database\Factories\TagFactory;

/**
 * Tag produk buatan admin (FR-04), mis. "Lebaran" atau "Best Seller".
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $show_badge tampil sebagai label di kartu produk
 */
final class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    /** Batas tag per produk. */
    public const PER_PRODUCT = 10;

    /** Label tag yang tampil di satu kartu produk. */
    public const BADGES_PER_CARD = 2;

    protected $table = 'tags';

    /** @var list<string> */
    protected $fillable = ['name', 'slug', 'show_badge'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['show_badge' => 'boolean'];
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_tag');
    }

    protected static function newFactory(): TagFactory
    {
        return TagFactory::new();
    }
}
