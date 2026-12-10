<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Enums;

/**
 * Syarat produk boleh aktif (FSD bagian 2). Berat > 0 sudah dijamin CHECK di product_variants.
 */
enum ActivationRequirement: string
{
    case ActiveVariant = 'active_variant';
    case Photo = 'photo';
    case Category = 'category';
    case SizeChart = 'size_chart';

    public function label(): string
    {
        return match ($this) {
            self::ActiveVariant => 'Minimal satu varian aktif.',
            self::Photo => 'Minimal satu foto produk.',
            self::Category => 'Produk harus punya kategori.',
            self::SizeChart => 'Produk harus punya size chart (kecuali kategori tanpa ukuran, mis. Tas).',
        };
    }
}
