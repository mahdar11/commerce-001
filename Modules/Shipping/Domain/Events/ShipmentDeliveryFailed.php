<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Paket diretur atau gagal dikirim; perlu tindakan CS (FSD §6). Dikirim sekali per kiriman. */
final readonly class ShipmentDeliveryFailed implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public string $orderNumber,
        public string $awbNumber,
        public string $reason,
    ) {}
}
