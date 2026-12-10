<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Paket diretur atau gagal dikirim: CS perlu menghubungi pembeli (FSD §6). */
final class DeliveryFailed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $orderNumber,
        public readonly string $awbNumber,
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
            ->subject("Gagal kirim: {$this->orderNumber}")
            ->line("Paket pesanan {$this->orderNumber} (resi {$this->awbNumber}) dinyatakan gagal kirim oleh JNE.")
            ->line("Status terakhir: {$this->reason}")
            ->line('Hubungi pembeli untuk memastikan alamat, lalu atur pengiriman ulang dengan JNE.')
            ->action('Lihat pesanan gagal kirim', url('/admin/orders?status=delivery_failed'));
    }
}
