<?php

declare(strict_types=1);

namespace Modules\Cart\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $customer_id
 * @property string|null $token SHA-256 token tamu
 * @property Carbon|null $expires_at
 */
final class Cart extends Model
{
    protected $table = 'carts';

    /** @var list<string> */
    protected $fillable = ['customer_id', 'token', 'expires_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }
}
