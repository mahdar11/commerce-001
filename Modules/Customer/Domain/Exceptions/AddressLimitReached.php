<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Exceptions;

use DomainException;

final class AddressLimitReached extends DomainException
{
    public static function of(int $max): self
    {
        return new self("Maksimal {$max} alamat. Hapus alamat yang tidak dipakai dulu.");
    }
}
