<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Enums;

/**
 * Status produk (FSD bagian 2): hanya `active` yang tampil di storefront.
 */
enum ProductStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';
}
