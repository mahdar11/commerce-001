<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Services\AccountDeletion;

/**
 * Konfirmasi hapus akun lewat email, bukan kata sandi: pembeli yang mendaftar dengan Google tidak
 * punya kata sandi, dan sesi yang dibajak saja tidak cukup untuk menghapus akun.
 */
final class ConfirmAccountDeletion extends Notification implements ShouldQueue
{
    use Queueable;

    public const VALID_MINUTES = 60;

    /** @return list<string> */
    public function via(Customer $customer): array
    {
        return ['mail'];
    }

    public function toMail(Customer $customer): MailMessage
    {
        $url = URL::temporarySignedRoute('customer.account-deletion.confirm', now()->addMinutes(self::VALID_MINUTES), [
            'customer' => $customer->ulid,
            'hash' => sha1($customer->email),
        ]);

        return (new MailMessage)
            ->subject('Konfirmasi hapus akun')
            ->greeting("Halo, {$customer->name}")
            ->line('Kami menerima permintaan untuk menghapus akun Anda. Buka link ini di peramban tempat Anda sudah masuk, lalu tekan tombol hapus. Setelah itu Anda masih punya '.AccountDeletion::GRACE_DAYS.' hari untuk membatalkan.')
            ->action('Lanjutkan hapus akun', $url)
            ->line('Link ini berlaku '.self::VALID_MINUTES.' menit. Bila bukan Anda yang meminta, abaikan email ini dan segera ganti kata sandi; akun Anda tidak berubah.');
    }
}
