<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Events;

use DateTimeImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Kurir menyatakan paket diterima (AC-10). Dikirim sekali per kiriman. */
final readonly class ShipmentDelivered implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public int $shipmentId,
        public string $awbNumber,
        public DateTimeImmutable $deliveredAt,
    ) {}
}
