<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts;

interface CustomerAddresses
{
    /** Alamat $addressId bila milik $customerId; null bila tidak ada atau milik orang lain. */
    public function find(int $customerId, int $addressId): ?AddressSnapshot;

    /**
     * Semua alamat pembeli, alamat utama di atas.
     *
     * @return list<AddressSnapshot>
     */
    public function forCustomer(int $customerId): array;
}
