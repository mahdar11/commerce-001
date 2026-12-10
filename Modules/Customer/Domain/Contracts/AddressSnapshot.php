<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts;

/** Alamat kirim pembeli; kecamatannya (kode tujuan JNE) ada di modul Shipping. */
final readonly class AddressSnapshot
{
    public function __construct(
        public int $id,
        public int $customerId,
        public string $label,
        public string $recipientName,
        public string $phone,
        public string $addressLine,
        public int $shippingLocationId,
        public string $postalCode,
        public bool $isDefault = false,
    ) {}
}
