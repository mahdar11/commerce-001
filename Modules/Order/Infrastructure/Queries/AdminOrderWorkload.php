<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Queries;

use Modules\Order\Domain\Contracts\OrderWorkload;
use Modules\Order\Domain\Enums\OrderStatus;

final class AdminOrderWorkload implements OrderWorkload
{
    public function __construct(private readonly AdminOrderQuery $orders) {}

    public function counts(): array
    {
        $counts = $this->orders->counts();

        return [
            'to_process' => $counts[OrderStatus::Paid->value],
            'awb_failed' => $counts[AdminOrderQuery::AWB_FAILED],
            'complaints' => $counts[AdminOrderQuery::COMPLAINT],
            'delivery_failed' => $counts[OrderStatus::DeliveryFailed->value],
        ];
    }
}
