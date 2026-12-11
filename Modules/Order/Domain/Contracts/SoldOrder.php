<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use DateTimeImmutable;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Satu order terjual untuk laporan. Sengaja tanpa nama, telepon, dan alamat pembeli (T12). */
final readonly class SoldOrder
{
    public function __construct(
        public string $number,
        public DateTimeImmutable $paidAt,
        public string $statusLabel,
        public int $units,
        public Money $goods,
        public Money $discount,
        public ?string $voucherCode,
        public Money $shipping,
        public Money $insurance,
        public Money $total,
    ) {}
}
