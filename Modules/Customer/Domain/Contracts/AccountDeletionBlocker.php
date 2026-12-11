<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts;

/**
 * Alasan sebuah akun belum boleh dihapus, menurut modul lain (mis. Order: pesanan masih berjalan).
 * Modul mendaftarkan implementasinya dengan tag TAG di service provider.
 */
interface AccountDeletionBlocker
{
    public const TAG = 'customer.account-deletion-blockers';

    /** @return string|null pesan untuk pembeli, atau null bila boleh dihapus */
    public function reason(int $customerId): ?string;
}
