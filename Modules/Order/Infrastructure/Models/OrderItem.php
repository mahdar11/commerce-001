<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int $variant_id
 * @property string $product_name
 * @property string $variant_label
 * @property string $sku
 * @property int $unit_price
 * @property string $price_group
 * @property int $qty
 * @property int $line_total
 * @property int $weight_g
 */
final class OrderItem extends Model
{
    public $timestamps = false;

    protected $table = 'order_items';

    /** @var list<string> */
    protected $fillable = ['order_id', 'variant_id', 'product_name', 'variant_label', 'sku', 'unit_price', 'price_group', 'qty', 'line_total', 'weight_g'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['unit_price' => 'integer', 'qty' => 'integer', 'line_total' => 'integer', 'weight_g' => 'integer', 'variant_id' => 'integer'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
