<?php

declare(strict_types=1);

namespace Modules\Cms\Domain\Exceptions;

use DomainException;

final class PageRequired extends DomainException
{
    public static function cannotDelete(): self
    {
        return new self('Halaman ini wajib ada. Sembunyikan saja bila belum siap.');
    }
}
