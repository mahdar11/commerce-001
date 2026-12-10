<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

use Modules\Inventory\Domain\Contracts\Exceptions\StockAdjustmentRejected;

/**
 * Stock opname (FSD §2, §8): stok fisik disamakan dengan hasil hitung, selisihnya dicatat
 * sebagai mutasi `adjust` beserta alasan.
 */
interface AdjustsStock
{
    /**
     * @param  int  $expectedOnHand  stok fisik yang dilihat admin saat menghitung; bila sudah berubah, ditolak
     * @return int selisih (hasil hitung − stok fisik sebelumnya), bukan 0
     *
     * @throws StockAdjustmentRejected
     */
    public function setCounted(int $variantId, int $counted, int $expectedOnHand, string $reason, int $adminId): int;
}
