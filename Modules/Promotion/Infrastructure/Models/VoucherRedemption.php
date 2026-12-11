<?php

declare(strict_types=1);

namespace Modules\Promotion\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pemakaian voucher oleh satu order. released = order tidak jadi dibayar, kuota sudah kembali.
 *
 * @property int $id
 * @property int $voucher_id
 * @property int $customer_id
 * @property int $order_id
 * @property int $discount_amount
 * @property string $status
 */
final class VoucherRedemption extends Model
{
    public const USED = 'used';

    public const RELEASED = 'released';

    protected $table = 'voucher_redemptions';

    /** @var list<string> */
    protected $fillable = ['voucher_id', 'customer_id', 'order_id', 'discount_amount', 'status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['voucher_id' => 'integer', 'customer_id' => 'integer', 'order_id' => 'integer', 'discount_amount' => 'integer'];
    }
}
