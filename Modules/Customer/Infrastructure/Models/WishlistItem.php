<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $product_id
 * @property Carbon $created_at
 */
final class WishlistItem extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'wishlist_items';

    /** @var list<string> */
    protected $fillable = ['customer_id', 'product_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['customer_id' => 'integer', 'product_id' => 'integer', 'created_at' => 'datetime'];
    }
}
