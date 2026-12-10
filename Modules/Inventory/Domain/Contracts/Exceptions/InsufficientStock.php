<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts\Exceptions;

use RuntimeException;

final class InsufficientStock extends RuntimeException
{
    public function __construct(public readonly int $variantId)
    {
        parent::__construct("Stok tidak cukup untuk varian {$variantId}.");
    }
}
