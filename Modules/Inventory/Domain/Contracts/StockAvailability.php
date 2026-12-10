<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

/**
 * Stok yang masih bisa dijual (on_hand − reserved), untuk keranjang dan halaman produk.
 * Hanya informasi; jaminan tidak overselling tetap di ReservesStock saat checkout (AC-01).
 */
interface StockAvailability
{
    /**
     * @param  list<int>  $variantIds
     * @return array<int, int> dikunci variant id; varian tanpa baris stok bernilai 0
     */
    public function availableFor(array $variantIds): array;
}
