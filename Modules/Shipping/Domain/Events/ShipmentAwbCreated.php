<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Resi JNE terbit (FSD §9: email "pesanan dikirim" + nomor resi). */
final readonly class ShipmentAwbCreated implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public int $shipmentId,
        public string $awbNumber,
    ) {}
}
