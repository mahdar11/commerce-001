<?php

declare(strict_types=1);

use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Domain\Contracts\Shipments;

/** Order yang JNE nyatakan diterima pada waktu "sekarang" saat dipanggil. */
function deliveredOrder(string $email = 'siti@example.test', OrderStatus $until = OrderStatus::Delivered): Order
{
    [, $order] = checkoutOneGamis(Customer::factory()->create(['name' => 'Siti Aminah', 'email' => $email]));
    $machine = app(OrderStateMachine::class);
    $machine->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);
    app(Shipments::class)->assignAwb($order->id, 'AWB'.$order->id.'0000000');
    $from = OrderStatus::Paid;
    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $to) {
        $machine->transition($order->id, $from, $to, $to === OrderStatus::Delivered ? 'shipping' : 'admin', null);
        $from = $to;
        if ($to === $until) {
            break;
        }
    }

    return $order->refresh();
}
