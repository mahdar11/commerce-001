<?php

declare(strict_types=1);

namespace Modules\Cart\Domain\Contracts;

/** Satu baris keranjang. buyable false bila stok habis/kurang atau varian tidak dijual lagi. */
final readonly class CartLine
{
    public function __construct(
        public int $variantId,
        public int $qty,
        public bool $buyable,
    ) {}
}
