<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Satu baris belanja dengan harga yang sudah dihitung server. */
final readonly class VoucherLine
{
    public function __construct(
        public int $variantId,
        public Money $lineTotal,
    ) {}
}
