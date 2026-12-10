<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Events;

/**
 * Varian (SKU) baru dibuat oleh generator. Didengar Inventory untuk membuat baris stok.
 * Dikirim di dalam transaksi pembuatan varian, sehingga listener sinkron ikut atomik.
 */
final readonly class VariantsGenerated
{
    /**
     * @param  list<int>  $variantIds
     */
    public function __construct(
        public int $productId,
        public array $variantIds,
    ) {}
}
