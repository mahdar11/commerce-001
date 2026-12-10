<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Mail;

use Illuminate\Notifications\Messages\MailMessage;

final class OrderPaymentReceived extends OrderMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->withItems($this->message("Pembayaran diterima: {$this->order->number}")
            ->line("Pembayaran {$this->order->grandTotal->format()} untuk pesanan {$this->order->number} sudah kami terima."))
            ->line('Pesanan sedang kami siapkan. Nomor resi JNE kami kirim lewat email setelah terbit.')
            ->action('Lihat pesanan', $this->orderUrl());
    }
}
