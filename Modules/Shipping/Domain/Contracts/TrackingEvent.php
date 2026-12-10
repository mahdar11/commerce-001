<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use DateTimeImmutable;

/** Satu baris riwayat pengiriman dari kurir. */
final readonly class TrackingEvent
{
    public function __construct(
        public DateTimeImmutable $occurredAt,
        public string $description,
        public ?string $code = null,
        public ?string $location = null,
        /** @var array<mixed> baris asli dari kurir, untuk arsip */
        public array $raw = [],
    ) {}
}
