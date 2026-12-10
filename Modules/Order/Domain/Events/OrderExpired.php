<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Order tidak dibayar sampai batas waktu; reservasi stok sudah dilepas. Payment mematikan link bayar. */
final readonly class OrderExpired implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public string $orderNumber,
    ) {}
}
