<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\ValueObjects;

/**
 * Satu nilai atribut yang dipilih admin untuk generator varian, mis. size=L atau color=HTM.
 */
final readonly class VariantOption
{
    public function __construct(
        public string $attributeCode,
        public int $valueId,
        public string $code,
    ) {}
}
