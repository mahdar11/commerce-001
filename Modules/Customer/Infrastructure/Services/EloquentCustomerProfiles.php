<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Services;

use Modules\Customer\Domain\Contracts\CustomerProfile;
use Modules\Customer\Domain\Contracts\CustomerProfiles;
use Modules\Customer\Infrastructure\Models\Customer;

final class EloquentCustomerProfiles implements CustomerProfiles
{
    public function find(int $customerId): ?CustomerProfile
    {
        $customer = Customer::query()->find($customerId);

        return $customer === null ? null : new CustomerProfile($customer->id, $customer->name, $customer->email);
    }
}
