<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Exceptions;

use DomainException;

/** Login Google ditolak; pesannya aman ditampilkan ke pembeli. */
final class GoogleSignInRejected extends DomainException
{
    public static function unverifiedEmail(): self
    {
        return new self('Email akun Google ini belum terverifikasi. Gunakan akun lain atau masuk dengan email.');
    }

    public static function linkedToAnotherGoogleAccount(): self
    {
        return new self('Email ini sudah terhubung dengan akun Google lain. Masuk dengan email dan kata sandi.');
    }

    public static function inactiveAccount(): self
    {
        return new self('Akun ini sudah tidak aktif. Hubungi kami bila ini keliru.');
    }
}
