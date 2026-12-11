<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Order selesai: otomatis setelah masa komplain lewat, atau ditutup admin. */
final readonly class OrderCompleted implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public string $orderNumber,
    ) {}
}
