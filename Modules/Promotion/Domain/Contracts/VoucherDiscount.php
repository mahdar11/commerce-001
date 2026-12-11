<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Voucher yang lolos pemeriksaan beserta potongannya untuk satu belanjaan. */
final readonly class VoucherDiscount
{
    public function __construct(
        public int $voucherId,
        public string $code,
        public Money $amount,
    ) {}
}
