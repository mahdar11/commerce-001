<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use DateTimeImmutable;
use Modules\SharedKernel\Domain\ValueObjects\Money;

final readonly class PlacedOrder
{
    public function __construct(
        public int $id,
        public string $ulid,
        public string $number,
        public Money $grandTotal,
        public DateTimeImmutable $paymentExpiresAt,
    ) {}
}
