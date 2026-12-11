<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use DateTimeInterface;
use InvalidArgumentException;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Order yang akan dibuat. Subtotal dan grand total dihitung di sini dari baris, bukan diterima
 * dari pemanggil (FSD §3).
 */
final readonly class NewOrder
{
    /**
     * @param  list<NewOrderLine>  $lines
     * @param  array<string, string|int|null>  $shippingAddress  snapshot alamat kirim
     */
    public function __construct(
        public int $customerId,
        public array $lines,
        public Money $shippingCost,
        public Money $discountTotal,
        public Money $insuranceCost,
        public array $shippingAddress,
        public ?string $notes,
        public DateTimeInterface $paymentExpiresAt,
        public ?int $voucherId = null,
        public ?string $voucherCode = null,
    ) {
        if ($lines === []) {
            throw new InvalidArgumentException('Order tanpa barang.');
        }

        $variantIds = array_map(fn (NewOrderLine $line) => $line->variantId, $lines);
        if (count($variantIds) !== count(array_unique($variantIds))) {
            throw new InvalidArgumentException('Satu varian hanya boleh satu baris.');
        }

        if ($discountTotal->amount > $this->subtotal()->amount) {
            throw new InvalidArgumentException('Diskon melebihi subtotal.');
        }
    }

    public function subtotal(): Money
    {
        return array_reduce($this->lines, fn (Money $sum, NewOrderLine $line) => $sum->add($line->lineTotal()), Money::of(0));
    }

    public function grandTotal(): Money
    {
        return $this->subtotal()->minus($this->discountTotal)->add($this->shippingCost)->add($this->insuranceCost);
    }

    public function weightG(): int
    {
        return array_sum(array_map(fn (NewOrderLine $line) => $line->weightG * $line->qty, $this->lines));
    }
}
