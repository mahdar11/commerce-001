<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Harga grup yang berlaku bila jumlah per produk ≥ minQty (FSD §12). */
final readonly class PriceTier
{
    public function __construct(
        public int $minQty,
        public Money $price,
    ) {}
}
