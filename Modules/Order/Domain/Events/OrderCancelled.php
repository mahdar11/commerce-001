<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Order dibatalkan; reservasi stok sudah dilepas. Payment memakai ini untuk mematikan link bayar. */
final readonly class OrderCancelled implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public string $orderNumber,
        public string $actorType,
    ) {}
}
