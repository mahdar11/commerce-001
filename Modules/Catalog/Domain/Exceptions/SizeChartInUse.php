<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;

/**
 * Size chart masih dirujuk produk, jadi tidak boleh dihapus. Pesan aman ditampilkan ke admin.
 */
final class SizeChartInUse extends DomainException
{
    public static function byProducts(int $count): self
    {
        return new self("Size chart masih dipakai {$count} produk. Ganti size chart produknya dulu.");
    }
}
