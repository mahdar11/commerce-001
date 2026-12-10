<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Modules\Customer\Infrastructure\Models\Customer;

/**
 * Email verifikasi pembeli, dikirim lewat queue agar pendaftaran tidak menunggu SMTP.
 * Link bertanda tangan memakai ulid (bukan id angka) dan hash email.
 */
final class VerifyCustomerEmail extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return list<string> */
    public function via(Customer $customer): array
    {
        return ['mail'];
    }

    public function toMail(Customer $customer): MailMessage
    {
        $minutes = (int) config('auth.verification.expire', 1440);
        $url = URL::temporarySignedRoute('customer.verification.verify', now()->addMinutes($minutes), [
            'customer' => $customer->ulid,
            'hash' => sha1($customer->getEmailForVerification()),
        ]);

        return (new MailMessage)
            ->subject('Verifikasi email Anda')
            ->greeting("Halo, {$customer->name}")
            ->line('Terima kasih sudah mendaftar. Klik tombol di bawah untuk memverifikasi email Anda.')
            ->action('Verifikasi email', $url)
            ->line('Link ini berlaku '.intdiv($minutes, 60).' jam. Abaikan email ini jika Anda tidak merasa mendaftar.');
    }
}
