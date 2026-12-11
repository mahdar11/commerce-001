<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Listeners;

use Illuminate\Auth\Events\Login;
use Modules\Identity\Infrastructure\Models\AdminUser;

/** Waktu masuk terakhir, untuk daftar akun admin. */
final class RecordAdminLogin
{
    public function handle(Login $event): void
    {
        if ($event->guard === 'admin' && $event->user instanceof AdminUser) {
            $event->user->forceFill(['last_login_at' => now()])->save();
        }
    }
}
