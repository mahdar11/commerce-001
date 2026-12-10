<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts\Exceptions;

use RuntimeException;

/** Transisi status di luar siklus order, atau status sudah diubah proses lain (FSD §7 → HTTP 409). */
final class InvalidOrderTransition extends RuntimeException
{
    public static function between(string $from, string $to): self
    {
        return new self("Order tidak bisa berpindah dari {$from} ke {$to}.");
    }
}
