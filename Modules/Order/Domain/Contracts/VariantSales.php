<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

final readonly class VariantSales
{
    public function __construct(
        public int $units,
        /** Harga barang sebelum diskon voucher. */
        public Money $revenue,
    ) {}
}
