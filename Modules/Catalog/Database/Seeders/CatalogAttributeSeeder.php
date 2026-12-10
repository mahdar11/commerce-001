<?php

declare(strict_types=1);

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;

/**
 * Atribut awal untuk generator varian. Aman dijalankan ulang: nilai yang sudah ada
 * (termasuk label yang sudah diubah admin) tidak ditimpa.
 */
final class CatalogAttributeSeeder extends Seeder
{
    /** Ukuran pakaian (PRD: S–XXL / all size) lalu ukuran sepatu dan sandal EU 36–45. */
    private const SIZES = [
        'XS' => 'XS', 'S' => 'S', 'M' => 'M', 'L' => 'L', 'XL' => 'XL', 'XXL' => 'XXL', 'ALL' => 'All size',
        '36' => '36', '37' => '37', '38' => '38', '39' => '39', '40' => '40',
        '41' => '41', '42' => '42', '43' => '43', '44' => '44', '45' => '45',
    ];

    /** Kode warna = segmen SKU (mis. MKN-0012-HTM-L). */
    private const COLORS = [
        'HTM' => ['Hitam', '#000000'],
        'PTH' => ['Putih', '#FFFFFF'],
        'ABU' => ['Abu-abu', '#9CA3AF'],
        'NVY' => ['Navy', '#1F2A44'],
        'BRU' => ['Biru', '#2563EB'],
        'MRH' => ['Merah', '#DC2626'],
        'MRN' => ['Maroon', '#7F1D1D'],
        'HJU' => ['Hijau', '#15803D'],
        'CKL' => ['Cokelat', '#78350F'],
        'KRM' => ['Krem', '#F5E6C8'],
        'MCA' => ['Moka', '#8B6B4F'],
        'PNK' => ['Pink', '#F9A8D4'],
    ];

    public function run(): void
    {
        $size = Attribute::firstOrCreate(['code' => 'size'], ['name' => 'Ukuran', 'type' => 'select']);
        $color = Attribute::firstOrCreate(['code' => 'color'], ['name' => 'Warna', 'type' => 'swatch']);

        $order = 0;
        foreach (self::SIZES as $value => $label) {
            AttributeValue::firstOrCreate(
                ['attribute_id' => $size->id, 'value' => (string) $value],
                ['label' => $label, 'sort_order' => $order++],
            );
        }

        $order = 0;
        foreach (self::COLORS as $value => [$label, $hex]) {
            AttributeValue::firstOrCreate(
                ['attribute_id' => $color->id, 'value' => $value],
                ['label' => $label, 'hex_color' => $hex, 'sort_order' => $order++],
            );
        }
    }
}
