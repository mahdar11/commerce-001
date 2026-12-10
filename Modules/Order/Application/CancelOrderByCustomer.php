<?php

declare(strict_types=1);

namespace Modules\Order\Application;

use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;

/** Pembeli hanya boleh membatalkan order yang belum dibayar (FSD §7). */
final class CancelOrderByCustomer
{
    public const REASON = 'Dibatalkan pembeli';

    public function __construct(private readonly OrderStateMachine $machine) {}

    /**
     * @throws InvalidOrderTransition
     */
    public function __invoke(Order $order): void
    {
        $this->machine->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Cancelled, 'customer', $order->customer_id, self::REASON);
    }
}
