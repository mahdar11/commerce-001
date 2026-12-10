<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Resi tidak bisa dibuat setelah semua percobaan (AC-06); admin perlu memasukkan resi manual. */
final readonly class ShipmentAwbFailed implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public string $orderNumber,
        public string $reason,
    ) {}
}
