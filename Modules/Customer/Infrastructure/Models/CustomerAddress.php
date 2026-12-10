<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Customer\Database\Factories\CustomerAddressFactory;

/**
 * @property int $id
 * @property int $customer_id
 * @property string $label
 * @property string $recipient_name
 * @property string $phone format 08xxxxxxxxxx
 * @property string $address_line
 * @property int $shipping_location_id kecamatan di modul Shipping (kode tujuan JNE)
 * @property string $postal_code
 * @property bool $is_default
 */
final class CustomerAddress extends Model
{
    /** @use HasFactory<CustomerAddressFactory> */
    use HasFactory;

    public const MAX_PER_CUSTOMER = 20;

    protected $table = 'customer_addresses';

    /** @var list<string> */
    protected $fillable = ['label', 'recipient_name', 'phone', 'address_line', 'shipping_location_id', 'postal_code'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'shipping_location_id' => 'integer'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    protected static function newFactory(): CustomerAddressFactory
    {
        return CustomerAddressFactory::new();
    }
}
