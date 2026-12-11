<?php

declare(strict_types=1);

namespace Modules\Audit\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu aksi tulis di panel admin. Append-only: model menolak update, dan trigger di database
 * menolak UPDATE/DELETE untuk catatan yang belum lewat masa retensi.
 *
 * @property int $id
 * @property string|null $causer_type admin
 * @property int|null $causer_id admin_users.id
 * @property string $event nama route, mis. admin.orders.ship
 * @property string|null $subject_type nama parameter route, mis. order, variant
 * @property string|null $subject_id
 * @property array<string, mixed> $properties outcome, status, input (sudah disaring), errors
 * @property string|null $ip_address
 * @property Carbon $created_at
 */
final class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'activity_logs';

    /** @var list<string> */
    protected $fillable = ['causer_type', 'causer_id', 'event', 'subject_type', 'subject_id', 'properties', 'ip_address'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['properties' => 'array', 'causer_id' => 'integer'];
    }

    protected static function booted(): void
    {
        self::updating(fn () => throw new LogicException('activity_logs hanya boleh ditambah.'));
    }
}
