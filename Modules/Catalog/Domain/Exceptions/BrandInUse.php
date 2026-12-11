<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;

/** Brand masih dirujuk produk (termasuk yang terhapus lunak). Pesan aman ditampilkan ke admin. */
final class BrandInUse extends DomainException
{
    public static function byProducts(int $count): self
    {
        return new self("Brand masih dipakai {$count} produk. Ganti brand produk itu dulu.");
    }
}
