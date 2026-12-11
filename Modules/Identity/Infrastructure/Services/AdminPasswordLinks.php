<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Services;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
use Illuminate\Support\Str;
use Modules\Audit\Domain\Contracts\AuditTrail;
use Modules\Identity\Domain\Exceptions\AdminChangeNotAllowed;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\SetAdminPassword;
use RuntimeException;

/** Link sekali pakai untuk membuat kata sandi admin; berlaku sesuai auth.passwords.admins.expire. */
final class AdminPasswordLinks
{
    public function __construct(
        private readonly PasswordBrokerFactory $passwords,
        private readonly AuditTrail $audit,
    ) {}

    /** @throws AdminChangeNotAllowed */
    public function send(AdminUser $admin): void
    {
        if (! $admin->is_active) {
            throw AdminChangeNotAllowed::inactive();
        }

        $admin->notify(new SetAdminPassword($this->broker()->createToken($admin)));
    }

    /** Link yang belum dipakai dibatalkan. */
    public function revoke(AdminUser $admin): void
    {
        $this->broker()->deleteToken($admin);
    }

    /** @return bool false bila link salah, kedaluwarsa, atau akunnya nonaktif */
    public function setPassword(string $email, string $token, string $password): bool
    {
        $status = $this->broker()->reset(
            ['email' => $email, 'token' => $token, 'password' => $password, 'is_active' => true],
            function (AdminUser $admin, string $password): void {
                $admin->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $this->audit->change('admin', $admin->id, $admin->name, ['password' => ['lama', 'baru']]);
            },
        );

        return $status === PasswordBroker::PASSWORD_RESET;
    }

    private function broker(): PasswordBroker
    {
        $broker = $this->passwords->broker('admins');

        return $broker instanceof PasswordBroker ? $broker : throw new RuntimeException('Password broker admin tidak dikenal.');
    }
}
