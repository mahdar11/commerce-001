<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

interface OrderSummaries
{
    public function find(int $orderId): ?OrderSummary;
}
