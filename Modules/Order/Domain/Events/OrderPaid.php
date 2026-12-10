<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Order dibayar dan stok sudah dikurangi. Shipping memakai ini untuk membuat resi JNE. */
final readonly class OrderPaid implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public string $orderNumber,
    ) {}
}
