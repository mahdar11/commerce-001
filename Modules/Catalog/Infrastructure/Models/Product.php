<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Catalog\Database\Factories\ProductFactory;

/**
 * @property int $id
 * @property string|null $code awalan SKU, mis. MKN-0012
 * @property string $name
 * @property string $slug
 * @property string $status
 */
final class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'products';

    /** @var list<string> */
    protected $fillable = ['code', 'name', 'slug', 'status'];

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }
}
