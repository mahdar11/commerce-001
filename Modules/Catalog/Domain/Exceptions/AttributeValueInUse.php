<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;

/**
 * Nilai atribut masih dipakai varian. Kodenya bagian dari SKU, jadi tidak boleh hilang.
 */
final class AttributeValueInUse extends DomainException
{
    public static function byVariants(string $label, int $count): self
    {
        return new self("{$label} masih dipakai {$count} varian, jadi tidak bisa dihapus.");
    }
}
