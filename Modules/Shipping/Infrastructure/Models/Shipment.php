<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string $courier
 * @property string $service_code
 * @property string $service_name
 * @property string $origin_code
 * @property string $destination_code
 * @property int $weight_g
 * @property int $cost
 * @property int|null $etd_from
 * @property int|null $etd_to
 * @property string|null $awb_number
 * @property string $status
 * @property string|null $awb_error
 * @property Carbon|null $shipped_at
 * @property Carbon|null $awb_failed_at
 * @property Carbon|null $delivered_at
 * @property string|null $label_path path di disk shipping.labels.disk
 */
final class Shipment extends Model
{
    protected $table = 'shipments';

    /** @var list<string> */
    protected $fillable = ['order_id', 'courier', 'service_code', 'service_name', 'origin_code', 'destination_code', 'weight_g', 'cost', 'etd_from', 'etd_to'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['weight_g' => 'integer', 'cost' => 'integer', 'etd_from' => 'integer', 'etd_to' => 'integer', 'raw_response' => 'array', 'awb_failed_at' => 'datetime', 'shipped_at' => 'datetime', 'delivered_at' => 'datetime'];
    }
}
