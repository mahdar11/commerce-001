<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Uang pembeli mungkin sudah masuk, tetapi pesanannya tidak bisa diselesaikan otomatis. */
final class PaymentNeedsAttention extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $orderNumber,
        public readonly string $invoiceId,
        public readonly ?int $amount,
        public readonly string $problem,
        public readonly string $action,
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
        $mail = (new MailMessage)
            ->subject("Pembayaran perlu dicek: {$this->orderNumber}")
            ->line("Pesanan {$this->orderNumber}: {$this->problem}");

        if ($this->amount !== null) {
            $mail->line('Jumlah yang dibayar: '.Money::of($this->amount)->format().'.');
        }

        return $mail
            ->line($this->action)
            ->line("Nomor invoice Xendit: {$this->invoiceId}")
            ->action('Buka daftar pesanan', url('/admin/orders'));
    }
}
