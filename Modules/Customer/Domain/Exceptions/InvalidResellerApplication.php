<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Exceptions;

use DateTimeInterface;
use DomainException;
use Modules\Customer\Domain\Enums\ResellerApplicationStatus;

/**
 * Pengajuan reseller atau peninjauannya ditolak. Pesan aman ditampilkan; field "application".
 */
final class InvalidResellerApplication extends DomainException
{
    public static function stillPending(): self
    {
        return new self('Pengajuan Anda masih ditinjau.');
    }

    public static function alreadyReseller(): self
    {
        return new self('Akun Anda sudah reseller.');
    }

    public static function tooSoon(DateTimeInterface $from): self
    {
        return new self('Anda bisa mengajukan lagi mulai '.$from->format('d-m-Y').'.');
    }

    public static function cannotMove(ResellerApplicationStatus $from, ResellerApplicationStatus $to): self
    {
        return new self("Pengajuan ini sudah {$from->label()}, jadi tidak bisa {$to->label()}.");
    }
}
