<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email ke admin order: resi JNE gagal dibuat dan perlu dimasukkan manual (AC-06). */
final class AwbCreationFailed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $orderNumber,
        public readonly string $reason,
    ) {
        $this->onQueue('notifications');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Resi JNE gagal dibuat: {$this->orderNumber}")
            ->line("Resi JNE untuk pesanan {$this->orderNumber} belum bisa dibuat setelah beberapa kali percobaan.")
            ->line("Alasan: {$this->reason}")
            ->line('Periksa data alamat dan konfigurasi JNE, lalu buat resi di dashboard JNE dan masukkan nomornya di panel admin.')
            ->action('Buka panel admin', url('/admin'));
    }
}
