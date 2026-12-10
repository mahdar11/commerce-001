<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Daftar harga satu varian untuk pembeli tertentu, untuk ditampilkan di halaman produk.
 * Tier hanya terisi untuk grup non-retail (reseller aktif); pembeli lain tidak pernah
 * menerima harga grup (FSD §12).
 */
final readonly class PriceTable
{
    /**
     * @param  list<PriceTier>  $tiers  urut min_qty naik; hanya tier yang tidak lebih mahal dari retail
     */
    public function __construct(
        public Money $retail,
        public array $tiers,
        /** Kode grup harga pembeli bila ada tier, selain itu kode grup retail. */
        public string $priceGroup,
    ) {}

    /** Tier dengan min_qty terbesar yang ≤ $productQty (jumlah gabungan produk ini), atau null untuk harga retail. */
    public function tierFor(int $productQty): ?PriceTier
    {
        $match = null;

        foreach ($this->tiers as $tier) {
            if ($tier->minQty <= $productQty) {
                $match = $tier;
            }
        }

        return $match;
    }

    public function unitPriceFor(int $productQty): Money
    {
        return $this->tierFor($productQty)->price ?? $this->retail;
    }
}
