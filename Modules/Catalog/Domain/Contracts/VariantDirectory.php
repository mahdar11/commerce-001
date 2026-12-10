<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Contracts;

/**
 * Kontrak publik Catalog: membaca varian (termasuk yang sudah tidak bisa dibeli) tanpa
 * menyentuh tabel Catalog dari modul lain.
 */
interface VariantDirectory
{
    /**
     * @param  list<int>  $variantIds
     * @return array<int, VariantSnapshot> dikunci variant id; varian yang tidak ada dilewati
     */
    public function find(array $variantIds): array;

    /**
     * Varian (belum dihapus) yang SKU atau nama produknya memuat $term, tanpa membedakan huruf besar.
     *
     * @return list<int> id varian, terbaru dulu, paling banyak $limit
     */
    public function idsMatching(string $term, int $limit = 500): array;
}
