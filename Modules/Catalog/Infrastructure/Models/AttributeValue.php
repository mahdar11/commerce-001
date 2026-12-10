<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Database\Factories\AttributeValueFactory;

/**
 * @property int $id
 * @property int $attribute_id
 * @property string $value kode yang masuk ke SKU, mis. HTM
 * @property string $label teks tampilan, mis. Hitam
 * @property string|null $hex_color
 * @property int $sort_order
 * @property-read Attribute $attribute
 */
final class AttributeValue extends Model
{
    /** @use HasFactory<AttributeValueFactory> */
    use HasFactory;

    protected $table = 'attribute_values';

    /** @var list<string> */
    protected $fillable = ['attribute_id', 'value', 'label', 'hex_color', 'sort_order'];

    /** @return BelongsTo<Attribute, $this> */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    protected static function newFactory(): AttributeValueFactory
    {
        return AttributeValueFactory::new();
    }
}
