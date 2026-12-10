<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Exceptions\AttributeValueInUse;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;

/**
 * Nilai atribut (ukuran, warna) dari panel admin. Kode nilai (value) masuk ke SKU varian,
 * jadi hanya ditetapkan saat dibuat dan tidak pernah diubah.
 */
final class AttributeValueEditor
{
    public function add(Attribute $attribute, string $value, string $label, ?string $hexColor, int $sortOrder): AttributeValue
    {
        return AttributeValue::create([
            'attribute_id' => $attribute->id,
            'value' => $value,
            'label' => $label,
            'hex_color' => $hexColor,
            'sort_order' => $sortOrder,
        ]);
    }

    public function update(AttributeValue $value, string $label, ?string $hexColor, int $sortOrder): AttributeValue
    {
        $value->update(['label' => $label, 'hex_color' => $hexColor, 'sort_order' => $sortOrder]);

        return $value;
    }

    public function delete(AttributeValue $value): void
    {
        DB::transaction(function () use ($value): void {
            // FOR UPDATE bentrok dengan kunci FK dari generator varian yang sedang berjalan,
            // jadi hitungan di bawah tidak terlewat varian yang baru dibuat.
            AttributeValue::query()->whereKey($value->id)->lockForUpdate()->firstOrFail();

            // Termasuk varian yang dihapus lunak: SKU-nya tetap tercatat di order lama.
            $variants = DB::table('variant_attribute_values')->where('attribute_value_id', $value->id)->count();

            if ($variants > 0) {
                throw AttributeValueInUse::byVariants($value->label, $variants);
            }

            $value->delete();
        });
    }
}
