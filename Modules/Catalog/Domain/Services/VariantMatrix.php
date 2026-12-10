<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Services;

use Modules\Catalog\Domain\ValueObjects\VariantOption;

/**
 * Menyusun semua kombinasi varian dari nilai atribut yang dipilih (FSD bagian 2: generator varian).
 *
 * Urutan atribut di setiap kombinasi mengikuti format SKU: warna, ukuran, lalu atribut lain
 * berdasarkan kode atribut. Urutan nilai di dalam satu atribut mengikuti urutan input.
 */
final class VariantMatrix
{
    private const LEADING_ATTRIBUTES = ['color', 'size'];

    /**
     * @param  list<VariantOption>  $options
     * @return list<list<VariantOption>>
     */
    public static function combinations(array $options): array
    {
        $groups = self::groupByAttribute($options);

        if ($groups === []) {
            return [];
        }

        $combinations = [[]];

        foreach ($groups as $group) {
            $next = [];

            foreach ($combinations as $partial) {
                foreach ($group as $option) {
                    $next[] = [...$partial, $option];
                }
            }

            $combinations = $next;
        }

        return $combinations;
    }

    /**
     * @param  list<VariantOption>  $options
     * @return list<list<VariantOption>>
     */
    private static function groupByAttribute(array $options): array
    {
        $groups = [];
        $seen = [];

        foreach ($options as $option) {
            if (isset($seen[$option->valueId])) {
                continue;
            }

            $seen[$option->valueId] = true;
            $groups[$option->attributeCode][] = $option;
        }

        uksort($groups, self::compareAttributes(...));

        return array_values($groups);
    }

    /**
     * Urutan atribut di SKU dan label varian: warna, ukuran, lalu kode atribut lain secara alfabet.
     */
    public static function compareAttributes(string $a, string $b): int
    {
        return self::rank($a) <=> self::rank($b) ?: strcmp($a, $b);
    }

    private static function rank(string $attributeCode): int
    {
        $position = array_search($attributeCode, self::LEADING_ATTRIBUTES, true);

        return $position === false ? count(self::LEADING_ATTRIBUTES) : $position;
    }
}
