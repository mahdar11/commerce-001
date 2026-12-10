<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Services;

use Modules\Customer\Domain\Contracts\AddressSnapshot;
use Modules\Customer\Domain\Contracts\CustomerAddresses;
use Modules\Customer\Infrastructure\Models\CustomerAddress;

final class EloquentCustomerAddresses implements CustomerAddresses
{
    public function find(int $customerId, int $addressId): ?AddressSnapshot
    {
        $address = CustomerAddress::query()->where('customer_id', $customerId)->find($addressId);

        return $address === null ? null : new AddressSnapshot(
            $address->id,
            $address->customer_id,
            $address->label,
            $address->recipient_name,
            $address->phone,
            $address->address_line,
            $address->shipping_location_id,
            $address->postal_code,
        );
    }
}
