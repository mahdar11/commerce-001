<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Customer\Infrastructure\Models\Customer;

/**
 * Link atur ulang kata sandi pembeli, lewat queue.
 */
final class ResetCustomerPassword extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token) {}

    /** @return list<string> */
    public function via(Customer $customer): array
    {
        return ['mail'];
    }

    public function toMail(Customer $customer): MailMessage
    {
        $minutes = (int) config('auth.passwords.users.expire', 60);
        $url = route('customer.password.reset', ['token' => $this->token, 'email' => $customer->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('Atur ulang kata sandi')
            ->greeting("Halo, {$customer->name}")
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.')
            ->action('Atur ulang kata sandi', $url)
            ->line("Link ini berlaku {$minutes} menit. Abaikan email ini jika Anda tidak memintanya; kata sandi Anda tidak berubah.");
    }
}
