<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Jejak perpindahan status, append-only (ERD).
 *
 * @property int $id
 * @property int $order_id
 * @property string|null $from_status
 * @property string $to_status
 * @property string $actor_type customer, admin, payment, shipping, system
 * @property int|null $actor_id
 * @property string|null $reason
 * @property Carbon $created_at
 */
final class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'order_status_histories';

    /** @var list<string> */
    protected $fillable = ['order_id', 'from_status', 'to_status', 'actor_type', 'actor_id', 'reason'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['actor_id' => 'integer'];
    }

    protected static function booted(): void
    {
        self::updating(fn () => throw new LogicException('Riwayat status order tidak boleh diubah.'));
        self::deleting(fn () => throw new LogicException('Riwayat status order tidak boleh dihapus.'));
    }
}
