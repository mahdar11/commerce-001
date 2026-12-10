<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Queries;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Services\VariantMatrix;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;

/**
 * Read model atribut dan nilainya untuk panel admin, urut warna, ukuran, lalu lainnya.
 */
final class AdminAttributeQuery
{
    /**
     * @return list<array{id: int, code: string, name: string, type: string, values: list<array{id: int, value: string, label: string, hex_color: string|null, sort_order: int, variants_count: int}>}>
     */
    public function all(): array
    {
        /** @var array<int, int> $usage */
        $usage = DB::table('variant_attribute_values')
            ->groupBy('attribute_value_id')
            ->selectRaw('attribute_value_id, count(*) as n')
            ->pluck('n', 'attribute_value_id')
            ->map(fn (mixed $n): int => (int) $n)
            ->all();

        $attributes = Attribute::query()
            ->with(['values' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->get()
            ->sort(fn (Attribute $a, Attribute $b) => VariantMatrix::compareAttributes($a->code, $b->code));

        return array_values($attributes->map(fn (Attribute $attribute) => [
            'id' => $attribute->id,
            'code' => $attribute->code,
            'name' => $attribute->name,
            'type' => $attribute->type,
            'values' => array_values($attribute->values->map(fn (AttributeValue $value) => [
                'id' => $value->id,
                'value' => $value->value,
                'label' => $value->label,
                'hex_color' => $value->hex_color,
                'sort_order' => $value->sort_order,
                'variants_count' => $usage[$value->id] ?? 0,
            ])->all()),
        ])->all());
    }
}
