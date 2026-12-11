<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Pemberitahuan terakhir ke email lama setelah akun dihapus. */
final class AccountDeleted extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun Anda sudah dihapus')
            ->greeting('Halo')
            ->line('Akun Anda beserta alamat, wishlist, dan keranjangnya sudah dihapus. Catatan pesanan yang pernah dibayar tetap kami simpan 10 tahun untuk pembukuan, lalu data pribadi di dalamnya dihapus.')
            ->line('Bila bukan Anda yang menghapusnya, segera hubungi kami.');
    }
}
