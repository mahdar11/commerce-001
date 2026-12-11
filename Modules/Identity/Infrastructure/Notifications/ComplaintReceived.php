<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Pembeli komplain atas pesanan yang sudah diterima: tim order menghubungi pembeli lalu menyelesaikannya. */
final class ComplaintReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $orderUlid,
        public readonly string $orderNumber,
        public readonly string $categoryLabel,
        public readonly string $description,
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
            ->subject("Komplain baru: {$this->orderNumber}")
            ->line("Pembeli mengajukan komplain untuk pesanan {$this->orderNumber}: {$this->categoryLabel}.")
            ->line("\"{$this->description}\"")
            ->line('Pesanan ini tidak akan selesai otomatis. Hubungi pembeli, lalu tandai selesai dengan catatan penyelesaiannya.')
            ->action('Buka pesanan', url("/admin/orders/{$this->orderUlid}"));
    }
}
