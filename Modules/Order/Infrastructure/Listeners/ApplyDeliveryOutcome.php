<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Listeners;

use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Domain\Events\ShipmentDelivered;
use Modules\Shipping\Domain\Events\ShipmentDeliveryFailed;
use Psr\Log\LoggerInterface;

/** FSD §7: shipped → delivered / delivery_failed hanya oleh modul Shipping. */
final class ApplyDeliveryOutcome
{
    public function __construct(
        private readonly OrderStateMachine $machine,
        private readonly LoggerInterface $log,
    ) {}

    public function handle(ShipmentDelivered|ShipmentDeliveryFailed $event): void
    {
        [$to, $reason] = $event instanceof ShipmentDelivered
            ? [OrderStatus::Delivered, null]
            : [OrderStatus::DeliveryFailed, mb_substr("JNE: {$event->reason}", 0, 255)];

        try {
            $this->machine->transition($event->orderId, OrderStatus::Shipped, $to, 'shipping', null, $reason);
        } catch (InvalidOrderTransition) {
            // Mis. order sudah diubah admin. Kiriman tetap tercatat; status order dibiarkan.
            $this->log->warning('Hasil pengiriman tidak diterapkan ke order', ['order' => $event->orderId, 'to' => $to->value]);
        }
    }
}
