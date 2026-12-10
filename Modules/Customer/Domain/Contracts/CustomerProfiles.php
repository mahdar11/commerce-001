<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts;

/** Nama dan email pembeli untuk modul lain (mis. data pembayar di invoice Xendit). */
interface CustomerProfiles
{
    public function find(int $customerId): ?CustomerProfile;
}
