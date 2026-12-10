<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;

final class InvalidVariantSelection extends DomainException
{
    public static function noAttributeValues(): self
    {
        return new self('Pilih minimal satu nilai atribut untuk membuat varian.');
    }

    public static function nonPositiveWeight(int $weightG): self
    {
        return new self("Berat varian harus lebih dari 0 gram, diterima {$weightG}.");
    }

    public static function missingProductCode(int $productId): self
    {
        return new self("Produk {$productId} belum punya kode produk untuk awalan SKU.");
    }

    /**
     * @param  list<int>  $ids
     */
    public static function unknownAttributeValues(array $ids): self
    {
        return new self('Nilai atribut tidak dikenal: '.implode(', ', $ids).'.');
    }
}
