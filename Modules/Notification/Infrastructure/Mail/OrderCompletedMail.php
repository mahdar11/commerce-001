<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Mail;

use Illuminate\Notifications\Messages\MailMessage;

final class OrderCompletedMail extends OrderMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->message("Pesanan selesai: {$this->order->number}")
            ->line("Pesanan {$this->order->number} sudah selesai. Terima kasih sudah berbelanja di toko kami.")
            ->line('Semoga pakaiannya pas dan nyaman dipakai. Kami tunggu pesanan Anda berikutnya.')
            ->action('Lihat pesanan', $this->orderUrl());
    }
}
