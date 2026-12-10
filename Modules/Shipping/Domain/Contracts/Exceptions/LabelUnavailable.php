<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts\Exceptions;

use RuntimeException;

/** Label hanya untuk paket yang sudah punya resi dan sedang disiapkan atau dikirim. Pesannya untuk admin. */
final class LabelUnavailable extends RuntimeException
{
    /** @param non-empty-list<string> $orderNumbers */
    public function __construct(public readonly array $orderNumbers)
    {
        parent::__construct('Label belum bisa dicetak untuk '.implode(', ', $orderNumbers).': resi belum terbit atau pesanan tidak sedang dikirim.');
    }
}
