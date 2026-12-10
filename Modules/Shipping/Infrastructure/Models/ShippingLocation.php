<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Shipping\Database\Factories\ShippingLocationFactory;
use Modules\Shipping\Domain\Contracts\LocationSnapshot;

/**
 * @property int $id
 * @property string $province
 * @property string $city
 * @property string $district
 * @property string|null $postal_code
 * @property string|null $jne_origin_code
 * @property string $jne_destination_code
 */
final class ShippingLocation extends Model
{
    /** @use HasFactory<ShippingLocationFactory> */
    use HasFactory;

    protected $table = 'shipping_locations';

    /** @var list<string> */
    protected $fillable = ['province', 'city', 'district', 'postal_code', 'jne_origin_code', 'jne_destination_code'];

    public function toSnapshot(): LocationSnapshot
    {
        return new LocationSnapshot($this->id, $this->province, $this->city, $this->district, $this->postal_code, $this->jne_destination_code);
    }

    protected static function newFactory(): ShippingLocationFactory
    {
        return ShippingLocationFactory::new();
    }
}
