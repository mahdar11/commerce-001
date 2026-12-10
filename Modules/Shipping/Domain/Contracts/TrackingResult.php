<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use DateTimeImmutable;

/**
 * Hasil tracking satu resi (FSD §6, pemetaan status): ada riwayat → dalam perjalanan;
 * diterima → delivered; retur/gagal → delivery_failed; resi belum dikenal kurir → unknown.
 */
final readonly class TrackingResult
{
    public const UNKNOWN = 'unknown';

    public const IN_TRANSIT = 'in_transit';

    public const DELIVERED = 'delivered';

    public const FAILED = 'delivery_failed';

    /**
     * @param  list<TrackingEvent>  $events
     * @param  array<mixed>  $raw  respons kurir untuk arsip (tanpa kredensial)
     */
    public function __construct(
        public string $status,
        public array $events = [],
        public ?DateTimeImmutable $deliveredAt = null,
        public ?string $lastStatus = null,
        public array $raw = [],
    ) {}

    public static function unknown(): self
    {
        return new self(self::UNKNOWN);
    }
}
