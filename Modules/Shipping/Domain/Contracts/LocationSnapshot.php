<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

/**
 * Data kecamatan untuk modul lain (alamat pembeli, checkout).
 */
final readonly class LocationSnapshot
{
    public function __construct(
        public int $id,
        public string $province,
        public string $city,
        public string $district,
        public ?string $postalCode,
        public string $jneDestinationCode,
    ) {}

    /** Mis. "Cicendo, Kota Bandung, Jawa Barat". */
    public function label(): string
    {
        return "{$this->district}, {$this->city}, {$this->province}";
    }
}
