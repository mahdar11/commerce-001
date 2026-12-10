<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Mail;

use Illuminate\Notifications\Messages\MailMessage;

final class OrderExpiredMail extends OrderMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->message("Batas pembayaran lewat: {$this->order->number}")
            ->line("Pembayaran untuk pesanan {$this->order->number} tidak kami terima sampai {$this->wib($this->order->paymentExpiresAt)}, jadi pesanan dibatalkan otomatis.")
            ->line('Barangnya masih bisa dipesan lagi selama stok tersedia.')
            ->action('Lihat pesanan', $this->orderUrl());
    }
}
