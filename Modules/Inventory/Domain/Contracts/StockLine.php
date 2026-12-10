<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

final readonly class StockLine
{
    public function __construct(
        public int $variantId,
        public int $qty,
    ) {}
}
