<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Exceptions;

use DomainException;

final class AccountCannotBeDeleted extends DomainException
{
    /** @param list<string> $reasons */
    public static function because(array $reasons): self
    {
        return new self(implode(' ', $reasons));
    }
}
