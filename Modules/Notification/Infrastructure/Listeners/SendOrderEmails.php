<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Listeners;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Modules\Customer\Domain\Contracts\CustomerProfiles;
use Modules\Notification\Infrastructure\Mail\OrderAwaitingPayment;
use Modules\Notification\Infrastructure\Mail\OrderCancelledMail;
use Modules\Notification\Infrastructure\Mail\OrderCompletedMail;
use Modules\Notification\Infrastructure\Mail\OrderDeliveredMail;
use Modules\Notification\Infrastructure\Mail\OrderExpiredMail;
use Modules\Notification\Infrastructure\Mail\OrderMail;
use Modules\Notification\Infrastructure\Mail\OrderPaymentReceived;
use Modules\Notification\Infrastructure\Mail\OrderShipped;
use Modules\Order\Domain\Contracts\OrderSummaries;
use Modules\Order\Domain\Events\OrderCancelled;
use Modules\Order\Domain\Events\OrderCompleted;
use Modules\Order\Domain\Events\OrderExpired;
use Modules\Order\Domain\Events\OrderPaid;
use Modules\Order\Domain\Events\OrderPlaced;
use Modules\Shipping\Domain\Contracts\Shipments;
use Modules\Shipping\Domain\Events\ShipmentAwbCreated;
use Modules\Shipping\Domain\Events\ShipmentDelivered;

/**
 * Email transaksional ke pembeli (FSD §9). Berjalan di antrean notifications, sehingga mail server
 * yang lambat tidak menahan checkout atau callback Xendit. Event dikirim sekali per transisi
 * (setelah commit), jadi satu email per kejadian.
 */
final class SendOrderEmails implements ShouldQueue
{
    public string $queue = 'notifications';

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(
        private readonly OrderSummaries $orders,
        private readonly CustomerProfiles $customers,
        private readonly Shipments $shipments,
        private readonly Config $config,
    ) {}

    public function handle(OrderPlaced|OrderPaid|OrderCancelled|OrderExpired|OrderCompleted|ShipmentAwbCreated|ShipmentDelivered $event): void
    {
        $order = $this->orders->find($event->orderId);
        $customer = $order === null ? null : $this->customers->find($order->customerId);

        if ($order === null || $customer === null) {
            return;
        }

        $mail = match (true) {
            $event instanceof OrderPlaced => new OrderAwaitingPayment($order, $customer->name),
            $event instanceof OrderPaid => new OrderPaymentReceived($order, $customer->name),
            $event instanceof OrderCancelled => new OrderCancelledMail($order, $customer->name),
            $event instanceof OrderExpired => new OrderExpiredMail($order, $customer->name),
            $event instanceof ShipmentAwbCreated => new OrderShipped(
                $order,
                $customer->name,
                $this->shipments->forOrder($order->id)->serviceName ?? 'JNE',
                $event->awbNumber,
            ),
            $event instanceof ShipmentDelivered => new OrderDeliveredMail($order, $customer->name, $event->deliveredAt, max(1, (int) $this->config->get('order.auto_complete_days', 3))),
            $event instanceof OrderCompleted => new OrderCompletedMail($order, $customer->name),
        };

        $this->send($customer->email, $customer->name, $mail);
    }

    private function send(string $email, string $name, OrderMail $mail): void
    {
        Notification::route('mail', [$email => $name])->notifyNow($mail);
    }
}
