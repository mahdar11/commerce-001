<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Pembeli mengajukan komplain atas pesanan yang sudah diterima; tim order perlu menindaklanjuti. */
final readonly class ComplaintFiled implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orderId,
        public string $orderUlid,
        public string $orderNumber,
        public string $categoryLabel,
        public string $description,
    ) {}
}
