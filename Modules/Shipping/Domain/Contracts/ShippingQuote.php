<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Satu pilihan layanan kirim. Estimasi hari null bila kurir tidak memberikannya.
 */
final readonly class ShippingQuote
{
    public function __construct(
        public string $service,
        public string $name,
        public Money $cost,
        public ?int $etdFrom,
        public ?int $etdTo,
    ) {}
}
