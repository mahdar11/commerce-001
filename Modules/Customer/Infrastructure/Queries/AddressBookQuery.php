<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Queries;

use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Shipping\Domain\Contracts\ShippingLocations;

/**
 * @phpstan-type AddressRow array{id: int, label: string, recipient_name: string, phone: string, address_line: string, shipping_location_id: int, location: string, postal_code: string, is_default: bool}
 */
final class AddressBookQuery
{
    public function __construct(private readonly ShippingLocations $locations) {}

    /**
     * Alamat utama di atas.
     *
     * @return list<AddressRow>
     */
    public function forCustomer(int $customerId): array
    {
        $addresses = CustomerAddress::query()->where('customer_id', $customerId)
            ->orderByDesc('is_default')->orderBy('id')->get();
        $labels = $this->locations->labels(array_values(array_unique($addresses->pluck('shipping_location_id')->all())));

        return array_values($addresses->map(fn (CustomerAddress $address) => $this->row($address, $labels))->all());
    }

    /**
     * @return AddressRow
     */
    public function one(CustomerAddress $address): array
    {
        return $this->row($address, $this->locations->labels([$address->shipping_location_id]));
    }

    /**
     * @param  array<int, string>  $labels
     * @return AddressRow
     */
    private function row(CustomerAddress $address, array $labels): array
    {
        return [
            'id' => $address->id,
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'address_line' => $address->address_line,
            'shipping_location_id' => $address->shipping_location_id,
            'location' => $labels[$address->shipping_location_id] ?? '',
            'postal_code' => $address->postal_code,
            'is_default' => $address->is_default,
        ];
    }
}
