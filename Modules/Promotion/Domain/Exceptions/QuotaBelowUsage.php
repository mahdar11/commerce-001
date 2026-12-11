<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\Exceptions;

use DomainException;

/** Admin menurunkan kuota di bawah jumlah pemakaian. */
final class QuotaBelowUsage extends DomainException
{
    public static function used(int $count): self
    {
        return new self("Voucher ini sudah dipakai {$count} kali; kuota tidak bisa kurang dari itu.");
    }
}
