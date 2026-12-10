<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;
use Modules\Catalog\Domain\Enums\ProductStatus;

final class InvalidStatusTransition extends DomainException
{
    public function __construct(public readonly ProductStatus $from, public readonly ProductStatus $to)
    {
        parent::__construct("Status produk tidak bisa berubah dari {$from->label()} ke {$to->label()}.");
    }
}
