<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Mail;

use Illuminate\Notifications\Messages\MailMessage;

final class OrderCancelledMail extends OrderMail
{
    public function toMail(object $notifiable): MailMessage
    {
        $mail = $this->message("Pesanan dibatalkan: {$this->order->number}")
            ->line("Pesanan {$this->order->number} sudah dibatalkan.");

        if ($this->order->cancelReason !== null && $this->order->cancelReason !== '') {
            $mail->line("Alasan: {$this->order->cancelReason}");
        }

        return $mail->line('Bila Anda sudah terlanjur membayar, balas email ini agar kami bantu proses pengembalian dana.')
            ->action('Lihat pesanan', $this->orderUrl());
    }
}
