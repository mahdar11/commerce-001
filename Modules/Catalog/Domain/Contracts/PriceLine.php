<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

/**
 * Satu baris belanja untuk PriceResolver. Jumlah ikut dikirim karena harga reseller
 * bertingkat dihitung dari jumlah per produk (FSD §12).
 */
final readonly class PriceLine
{
    public function __construct(
        public int $variantId,
        public int $qty,
    ) {}
}
