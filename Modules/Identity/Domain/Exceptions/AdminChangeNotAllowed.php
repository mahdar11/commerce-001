<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exceptions;

use DomainException;

/** Perubahan akun admin yang ditolak aturan bisnis. */
final class AdminChangeNotAllowed extends DomainException
{
    private function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function ownRole(): self
    {
        return new self('role', 'Peran akun Anda sendiri hanya bisa diubah Super Admin lain.');
    }

    public static function ownAccess(): self
    {
        return new self('user', 'Akses akun Anda sendiri hanya bisa diubah Super Admin lain.');
    }

    public static function actorLostAccess(): self
    {
        return new self('user', 'Anda sudah tidak berhak mengelola akun admin.');
    }

    public static function inactive(): self
    {
        return new self('user', 'Akun ini nonaktif. Aktifkan dulu sebelum mengirim link kata sandi.');
    }
}
