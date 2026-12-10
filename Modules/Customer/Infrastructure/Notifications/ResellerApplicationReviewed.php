<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Customer\Domain\Enums\ResellerApplicationStatus;
use Modules\Customer\Infrastructure\Models\Customer;

/**
 * Kabar hasil peninjauan reseller ke pembeli (FSD §12 langkah 2).
 */
final class ResellerApplicationReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ResellerApplicationStatus $status,
        public readonly ?string $note,
    ) {}

    /** @return list<string> */
    public function via(Customer $customer): array
    {
        return ['mail'];
    }

    public function toMail(Customer $customer): MailMessage
    {
        $mail = (new MailMessage)->greeting("Halo, {$customer->name}");

        $mail = match ($this->status) {
            ResellerApplicationStatus::Approved => $mail
                ->subject('Pengajuan reseller disetujui')
                ->line('Akun Anda sekarang reseller. Harga reseller tampil setelah Anda masuk ke akun.'),
            ResellerApplicationStatus::Revoked => $mail
                ->subject('Status reseller dicabut')
                ->line('Akun Anda kembali memakai harga retail.'),
            default => $mail
                ->subject('Pengajuan reseller belum disetujui')
                ->line('Pengajuan reseller Anda belum bisa kami setujui.'),
        };

        if ($this->note !== null && $this->note !== '') {
            $mail->line("Alasan: {$this->note}");
        }

        return $mail->action('Lihat akun', route('customer.reseller'));
    }
}
