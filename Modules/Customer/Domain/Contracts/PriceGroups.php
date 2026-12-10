<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts;

interface PriceGroups
{
    /**
     * Grup harga pembeli. Tamu (null), akun yang tidak ada, dan akun terhapus mendapat grup default,
     * jadi harga reseller hanya berlaku untuk akun reseller yang aktif dan login (FSD §12).
     */
    public function forCustomer(?int $customerId): PriceGroup;

    /** Grup default (retail). */
    public function default(): PriceGroup;

    /** Grup reseller, yang harganya diatur admin per varian dan tier jumlah. */
    public function reseller(): PriceGroup;
}
