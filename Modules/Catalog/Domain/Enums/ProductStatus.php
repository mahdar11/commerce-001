<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Enums;

/**
 * Status produk (FSD bagian 2): draft → active → archived. Hanya `active` yang tampil di storefront.
 */
enum ProductStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => $next === self::Active,
            self::Active => $next === self::Archived,
            self::Archived => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Active => 'Aktif',
            self::Archived => 'Diarsipkan',
        };
    }
}
