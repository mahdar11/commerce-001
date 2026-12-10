<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Order baru menunggu pembayaran (FSD §9: email "menunggu pembayaran"). */
final readonly class OrderPlaced implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public string $orderNumber,
    ) {}
}
