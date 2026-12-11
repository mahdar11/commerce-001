<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Customer\Infrastructure\Models\Customer;

/** Akun dinonaktifkan dan menunggu dihapus; memberi tahu cara membatalkannya. */
final class AccountDeletionScheduled extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return list<string> */
    public function via(Customer $customer): array
    {
        return ['mail'];
    }

    public function toMail(Customer $customer): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun Anda akan dihapus')
            ->greeting("Halo, {$customer->name}")
            ->line("Akun Anda sudah dinonaktifkan dan akan dihapus permanen pada {$customer->deletionDate()}.")
            ->line('Berubah pikiran, atau bukan Anda yang memintanya? Masuk sebelum waktu itu lalu pilih "Batalkan penghapusan".')
            ->action('Masuk untuk membatalkan', route('customer.login'))
            ->line('Bila Anda memang ingin menghapus akun, abaikan email ini.');
    }
}
