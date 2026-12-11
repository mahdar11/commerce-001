<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Identity\Infrastructure\Models\AdminUser;

/** Link untuk membuat atau mengganti kata sandi akun admin. */
final class SetAdminPassword extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token)
    {
        $this->onQueue('notifications');
    }

    /** @return list<string> */
    public function via(AdminUser $admin): array
    {
        return ['mail'];
    }

    public function toMail(AdminUser $admin): MailMessage
    {
        $hours = intdiv((int) config('auth.passwords.admins.expire'), 60);

        return (new MailMessage)
            ->subject('Buat kata sandi akun admin')
            ->greeting("Halo, {$admin->name}")
            ->line('Super Admin mengirim link ini supaya Anda bisa membuat kata sandi untuk panel admin '.config('app.name').'.')
            ->action('Buat kata sandi', route('admin.password.edit', ['token' => $this->token, 'email' => $admin->email]))
            ->line("Link ini berlaku {$hours} jam dan hanya bisa dipakai sekali. Saat pertama masuk, siapkan aplikasi autentikator di ponsel untuk verifikasi dua langkah.")
            ->line('Jangan teruskan email ini. Abaikan bila Anda tidak mengenalinya.');
    }
}
