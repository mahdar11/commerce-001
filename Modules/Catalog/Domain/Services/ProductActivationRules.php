<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Services;

use Modules\Catalog\Domain\Enums\ActivationRequirement;
use Modules\Catalog\Domain\ValueObjects\ProductActivationFacts;

/**
 * Produk aktif wajib punya ≥ 1 varian aktif, ≥ 1 foto, kategori, dan size chart
 * (kecuali kategori tanpa ukuran badan, mis. Tas). FSD bagian 2.
 */
final class ProductActivationRules
{
    /**
     * @return list<ActivationRequirement> semua syarat yang belum terpenuhi; kosong berarti boleh aktif
     */
    public static function missing(ProductActivationFacts $facts): array
    {
        $missing = [];

        if (! $facts->hasActiveVariant) {
            $missing[] = ActivationRequirement::ActiveVariant;
        }

        if ($facts->photoCount < 1) {
            $missing[] = ActivationRequirement::Photo;
        }

        if (! $facts->hasCategory) {
            $missing[] = ActivationRequirement::Category;
        }

        if ($facts->sizeChartRequired && ! $facts->hasSizeChart) {
            $missing[] = ActivationRequirement::SizeChart;
        }

        return $missing;
    }
}
