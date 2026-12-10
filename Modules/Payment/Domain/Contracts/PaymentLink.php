<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Contracts;

use DateTimeImmutable;

final readonly class PaymentLink
{
    public function __construct(
        public string $url,
        public DateTimeImmutable $expiresAt,
    ) {}
}
