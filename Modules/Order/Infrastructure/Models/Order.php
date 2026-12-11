<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Order\Domain\Enums\OrderStatus;

/**
 * @property int $id
 * @property string $ulid
 * @property string $order_number
 * @property int $customer_id
 * @property int|null $voucher_id
 * @property string|null $voucher_code
 * @property OrderStatus $status
 * @property int $subtotal
 * @property int $discount_total
 * @property int $shipping_cost
 * @property int $insurance_cost
 * @property int $grand_total
 * @property int $total_weight_g
 * @property array<string, string|int|null> $shipping_address
 * @property string|null $notes
 * @property Carbon $payment_expires_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 * @property Carbon|null $delivered_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $archived_at akun pembelinya dihapus (NFR-10)
 * @property Carbon|null $personal_data_erased_at
 * @property Carbon $created_at
 */
final class Order extends Model
{
    protected $table = 'orders';

    // Status, waktu bayar, dan pembatalan sengaja tidak fillable: hanya diubah lewat OrderStateMachine.
    /** @var list<string> */
    protected $fillable = [
        'ulid', 'order_number', 'customer_id', 'voucher_id', 'voucher_code', 'subtotal', 'discount_total', 'shipping_cost', 'insurance_cost',
        'grand_total', 'total_weight_g', 'shipping_address', 'notes', 'payment_expires_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'voucher_id' => 'integer',
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'shipping_cost' => 'integer',
            'insurance_cost' => 'integer',
            'grand_total' => 'integer',
            'total_weight_g' => 'integer',
            'shipping_address' => 'array',
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
            'personal_data_erased_at' => 'datetime',
        ];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }
}
