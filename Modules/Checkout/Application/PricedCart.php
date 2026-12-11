<?php

declare(strict_types=1);

namespace Modules\Checkout\Application;

use Modules\Cart\Domain\Contracts\CartLine;
use Modules\Order\Domain\Contracts\NewOrderLine;
use Modules\Promotion\Domain\Contracts\VoucherLine;

/** Isi keranjang yang bisa dipesan, dengan harga dari server. */
final readonly class PricedCart
{
    /**
     * @param  non-empty-list<CartLine>  $cartLines
     * @param  non-empty-list<NewOrderLine>  $orderLines
     */
    public function __construct(
        public array $cartLines,
        public array $orderLines,
    ) {}

    public function weightG(): int
    {
        return array_sum(array_map(fn (NewOrderLine $line) => $line->weightG * $line->qty, $this->orderLines));
    }

    /** @return non-empty-list<VoucherLine> */
    public function voucherLines(): array
    {
        return array_map(fn (NewOrderLine $line) => new VoucherLine($line->variantId, $line->lineTotal()), $this->orderLines);
    }
}
