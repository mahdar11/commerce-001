<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\ValueObjects;

use InvalidArgumentException;
use Modules\Promotion\Domain\Enums\VoucherType;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Besar potongan voucher (FSD §3): min(nilai voucher, maks diskon, subtotal). */
final readonly class VoucherTerms
{
    public function __construct(
        public VoucherType $type,
        public int $value,
        public ?int $maxDiscount = null,
    ) {
        if ($value < 1 || ($type === VoucherType::Percent && $value > 100)) {
            throw new InvalidArgumentException('Nilai voucher tidak valid.');
        }

        if ($maxDiscount !== null && $maxDiscount < 1) {
            throw new InvalidArgumentException('Batas potongan tidak valid.');
        }
    }

    public function discount(Money $subtotal): Money
    {
        $amount = match ($this->type) {
            VoucherType::Fixed => $this->value,
            // Dibulatkan ke bawah ke rupiah utuh.
            VoucherType::Percent => intdiv($subtotal->amount * $this->value, 100),
        };

        return Money::of(min($amount, $this->maxDiscount ?? $amount, $subtotal->amount));
    }
}
