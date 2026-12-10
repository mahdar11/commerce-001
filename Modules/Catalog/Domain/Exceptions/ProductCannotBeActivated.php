<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Exceptions;

use DomainException;
use Modules\Catalog\Domain\Enums\ActivationRequirement;

final class ProductCannotBeActivated extends DomainException
{
    /**
     * @param  list<ActivationRequirement>  $missing
     */
    public function __construct(public readonly int $productId, public readonly array $missing)
    {
        parent::__construct("Produk {$productId} belum bisa diaktifkan: ".implode(' ', array_map(
            fn (ActivationRequirement $r) => $r->label(),
            $missing,
        )));
    }
}
