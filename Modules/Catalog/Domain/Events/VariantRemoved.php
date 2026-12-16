<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Events;

/**
 * Varian produk draf dihapus (soft delete). Didengar Inventory untuk membuang baris stoknya yang
 * kosong, supaya varian itu tidak muncul di halaman Stok dan peringatan stok habis.
 * Dikirim di dalam transaksi penghapusan, sehingga listener sinkron ikut atomik.
 */
final readonly class VariantRemoved
{
    public function __construct(
        public int $productId,
        public int $variantId,
    ) {}
}
