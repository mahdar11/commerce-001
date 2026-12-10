<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Mail;

use Illuminate\Notifications\Messages\MailMessage;
use Modules\Order\Domain\Contracts\OrderSummary;

final class OrderShipped extends OrderMail
{
    public function __construct(
        OrderSummary $order,
        string $customerName,
        public readonly string $serviceName,
        public readonly string $awbNumber,
    ) {
        parent::__construct($order, $customerName);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->message("Nomor resi pesanan {$this->order->number}")
            ->line("Resi untuk pesanan {$this->order->number} sudah terbit.")
            ->line("No. resi {$this->serviceName}: {$this->awbNumber}")
            ->line('Paket diserahkan ke JNE dalam 1×24 jam kerja. Status pengiriman bisa dilacak di jne.co.id dengan nomor resi di atas.')
            ->action('Lihat pesanan', $this->orderUrl());
    }
}
