<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Enums;

/**
 * Grup harga pelanggan (FR-21). Reseller hanya lewat persetujuan admin, tidak pernah dari input pembeli.
 */
enum CustomerGroupCode: string
{
    case Retail = 'retail';
    case Reseller = 'reseller';
}
