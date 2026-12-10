<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use Modules\Order\Domain\Contracts\OrderLifecycle;
use Modules\Order\Domain\Enums\OrderStatus;

final class StateMachineOrderLifecycle implements OrderLifecycle
{
    public function __construct(private readonly OrderStateMachine $machine) {}

    public function markPaid(int $orderId, string $paymentReference): void
    {
        $this->machine->transition($orderId, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null, "Xendit {$paymentReference}");
    }

    public function expire(int $orderId, string $reason): void
    {
        $this->machine->transition($orderId, OrderStatus::PendingPayment, OrderStatus::Expired, 'system', null, $reason);
    }
}
