<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Gateway;

use Modules\Order\Domain\Contracts\PayableOrder;

final readonly class InvoiceRequest
{
    public function __construct(
        public PayableOrder $order,
        public string $payerName,
        public string $payerEmail,
        public int $durationSeconds,
        public string $returnUrl,
    ) {}
}
