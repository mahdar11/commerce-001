<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $order_id
 * @property int $variant_id
 * @property int $qty
 * @property string $status
 */
final class StockReservation extends Model
{
    protected $table = 'stock_reservations';

    /** @var list<string> */
    protected $fillable = ['order_id', 'variant_id', 'qty', 'status', 'expires_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
