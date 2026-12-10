<?php

declare(strict_types=1);

namespace Modules\Cart\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $cart_id
 * @property int $variant_id
 * @property int $qty
 * @property int $added_unit_price
 */
final class CartItem extends Model
{
    protected $table = 'cart_items';

    /** @var list<string> */
    protected $fillable = ['cart_id', 'variant_id', 'qty', 'added_unit_price'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['qty' => 'integer', 'added_unit_price' => 'integer'];
    }
}
