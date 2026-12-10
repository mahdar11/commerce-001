<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Mail;

use Illuminate\Notifications\Messages\MailMessage;

final class OrderAwaitingPayment extends OrderMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->withItems($this->message("Menunggu pembayaran: {$this->order->number}")
            ->line("Terima kasih, pesanan {$this->order->number} sudah kami terima."))
            ->line("Bayar sebelum {$this->wib($this->order->paymentExpiresAt)}. Setelah itu pesanan dibatalkan otomatis dan stoknya dilepas.")
            ->action('Bayar sekarang', $this->orderUrl());
    }
}
