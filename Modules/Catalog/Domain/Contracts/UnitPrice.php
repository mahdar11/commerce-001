<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Harga satuan hasil PriceResolver beserta grup harga yang dipakai, untuk snapshot
 * order_items.unit_price dan order_items.price_group (AC-13).
 */
final readonly class UnitPrice
{
    public function __construct(
        public Money $price,
        /** Kode grup harga: retail, atau reseller bila tier reseller benar-benar dipakai. */
        public string $priceGroup,
    ) {}
}
