<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $variant_id
 * @property int $on_hand
 * @property int $reserved
 * @property int $low_stock_threshold
 * @property int $version
 */
final class InventoryStock extends Model
{
    protected $table = 'inventory_stocks';

    protected $primaryKey = 'variant_id';

    public $incrementing = false;

    public const CREATED_AT = null;

    public const UPDATED_AT = 'updated_at';

    /** @var list<string> */
    protected $fillable = ['variant_id', 'on_hand', 'reserved', 'low_stock_threshold', 'version'];

    /** Tersedia untuk pembeli: on_hand − reserved (FSD bagian 2). */
    public function available(): int
    {
        return $this->on_hand - $this->reserved;
    }
}
