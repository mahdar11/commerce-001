<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\ValueObjects;

final readonly class ProductActivationFacts
{
    public function __construct(
        public bool $hasActiveVariant,
        public int $photoCount,
        public bool $hasCategory,
        public bool $sizeChartRequired,
        public bool $hasSizeChart,
    ) {}
}
