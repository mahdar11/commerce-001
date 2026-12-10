<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Satu kejadian di riwayat kurir. Hanya ditambah, tidak diubah.
 *
 * @property int $id
 * @property int $shipment_id
 * @property Carbon $occurred_at
 * @property string|null $code
 * @property string $description
 * @property string|null $location
 * @property array<string, mixed>|null $raw
 */
final class ShipmentTracking extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'shipment_trackings';

    /** @var list<string> */
    protected $fillable = ['shipment_id', 'occurred_at', 'code', 'description', 'location', 'raw'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'raw' => 'array'];
    }
}
