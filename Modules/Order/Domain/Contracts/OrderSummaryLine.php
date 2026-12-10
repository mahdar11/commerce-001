<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

final readonly class OrderSummaryLine
{
    public function __construct(
        public string $productName,
        public string $variantLabel,
        public int $qty,
        public Money $lineTotal,
    ) {}
}
