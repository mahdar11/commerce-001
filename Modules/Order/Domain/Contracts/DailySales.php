<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

final readonly class DailySales
{
    public function __construct(
        public int $orders,
        /** Harga barang setelah diskon, tanpa ongkir. */
        public Money $net,
    ) {}
}
