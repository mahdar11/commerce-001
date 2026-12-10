<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts;

/**
 * Grup harga pelanggan (customer_groups) untuk modul lain, mis. Catalog saat memilih harga.
 */
final readonly class PriceGroup
{
    public function __construct(
        public int $id,
        /** retail atau reseller; disimpan apa adanya di order_items.price_group. */
        public string $code,
        public string $name,
        /** Grup default (retail) memakai harga product_variants.price, tanpa tabel harga khusus. */
        public bool $isDefault,
    ) {}
}
