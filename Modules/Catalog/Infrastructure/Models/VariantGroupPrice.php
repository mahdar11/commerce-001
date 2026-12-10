<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu tier harga grup (reseller) untuk satu varian: berlaku bila jumlah per produk ≥ min_qty.
 *
 * @property int $id
 * @property int $variant_id
 * @property int $customer_group_id
 * @property int $min_qty
 * @property int $price
 */
final class VariantGroupPrice extends Model
{
    protected $table = 'variant_group_prices';

    /** @var list<string> */
    protected $fillable = ['variant_id', 'customer_group_id', 'min_qty', 'price'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['min_qty' => 'integer', 'price' => 'integer'];
    }
}
