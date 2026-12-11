<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Database\Factories\BrandFactory;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $logo_path WebP di disk catalog.images.disk
 */
final class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    protected $table = 'brands';

    /** @var list<string> */
    protected $fillable = ['name', 'slug', 'logo_path'];

    protected static function newFactory(): BrandFactory
    {
        return BrandFactory::new();
    }
}
