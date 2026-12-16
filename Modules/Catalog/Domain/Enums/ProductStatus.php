<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Enums;

/**
 * Status produk (FSD bagian 2): draft → active ⇄ archived. Hanya `active` yang tampil di storefront.
 * `archived` ditampilkan sebagai "Nonaktif": produk disembunyikan dari toko dan bisa diaktifkan lagi.
 * Produk tidak pernah kembali ke draf, karena variannya mungkin sudah pernah dipesan.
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
            self::Archived => $next === self::Active,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Active => 'Aktif',
            self::Archived => 'Nonaktif',
        };
    }
}
