<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

final readonly class PayableLine
{
    public function __construct(
        public string $name,
        public int $qty,
        public Money $unitPrice,
    ) {}
}
