<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

/** Kategori untuk modul lain, mis. Promotion membatasi voucher ke kategori tertentu. */
interface CategoryDirectory
{
    /**
     * Semua kategori dalam urutan pohon, untuk pilihan di form admin.
     *
     * @return list<array{id: int, label: string}>
     */
    public function options(): array;

    /**
     * Kategori produk tiap varian beserta semua induknya. Varian yang produknya tanpa kategori tidak ikut.
     *
     * @param  list<int>  $variantIds
     * @return array<int, list<int>> dikunci variant id
     */
    public function ofVariants(array $variantIds): array;
}
