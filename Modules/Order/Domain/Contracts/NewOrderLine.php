<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use InvalidArgumentException;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Baris order: snapshot varian dan harga dari PriceResolver pada saat checkout. */
final readonly class NewOrderLine
{
    public function __construct(
        public int $variantId,
        public string $productName,
        public string $variantLabel,
        public string $sku,
        public Money $unitPrice,
        /** Kode grup harga yang dipakai (retail/reseller), untuk AC-13. */
        public string $priceGroup,
        public int $qty,
        public int $weightG,
    ) {
        if ($qty < 1 || $weightG < 0) {
            throw new InvalidArgumentException('Qty minimal 1 dan berat tidak boleh negatif.');
        }
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice->times($this->qty);
    }
}
