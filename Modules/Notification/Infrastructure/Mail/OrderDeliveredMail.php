<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Mail;

use DateTimeImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Modules\Order\Domain\Contracts\OrderSummary;

final class OrderDeliveredMail extends OrderMail
{
    public function __construct(
        OrderSummary $order,
        string $customerName,
        public readonly DateTimeImmutable $deliveredAt,
        public readonly int $complaintDays = 3,
    ) {
        parent::__construct($order, $customerName);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->message("Pesanan diterima: {$this->order->number}")
            ->line("Menurut JNE, paket pesanan {$this->order->number} sudah diterima pada {$this->wib($this->deliveredAt)}.")
            ->line("Terima kasih sudah berbelanja. Bila paket belum sampai di tangan Anda atau isinya tidak sesuai, ajukan komplain dari halaman pesanan dalam {$this->complaintDays} hari. Setelah itu pesanan otomatis selesai.")
            ->action('Lihat pesanan', $this->orderUrl());
    }
}
