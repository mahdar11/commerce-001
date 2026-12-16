<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;

/**
 * Varian hanya boleh dihapus selama produknya draf dan stoknya kosong. Setelah produk aktif,
 * varian bisa sudah dipesan atau ada di keranjang, jadi cukup dinonaktifkan.
 */
final class VariantCannotBeRemoved extends DomainException
{
    public static function productNotDraft(): self
    {
        return new self('Varian hanya bisa dihapus selama produk masih draf. Nonaktifkan varian ini bila tidak dijual lagi.');
    }

    public static function hasStock(string $sku, int $stock): self
    {
        return new self("Varian {$sku} masih punya stok {$stock}. Kosongkan lewat stock opname sebelum menghapusnya.");
    }
}
