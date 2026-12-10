<?php

declare(strict_types=1);

use Modules\Catalog\Domain\Services\VariantMatrix;
use Modules\Catalog\Domain\ValueObjects\VariantOption;

function variantOption(string $attribute, int $id, string $code): VariantOption
{
    return new VariantOption($attribute, $id, $code);
}

/**
 * @param  list<list<VariantOption>>  $combinations
 * @return list<string>
 */
function comboCodes(array $combinations): array
{
    return array_map(
        fn (array $combo) => implode('-', array_map(fn (VariantOption $o) => $o->code, $combo)),
        $combinations,
    );
}

it('builds every size × color combination with color before size', function () {
    $combinations = VariantMatrix::combinations([
        variantOption('size', 1, 'S'), variantOption('size', 2, 'M'), variantOption('size', 3, 'L'),
        variantOption('color', 10, 'HTM'), variantOption('color', 11, 'NVY'),
    ]);

    expect(comboCodes($combinations))->toBe([
        'HTM-S', 'HTM-M', 'HTM-L',
        'NVY-S', 'NVY-M', 'NVY-L',
    ]);
});

it('places other attributes after color and size, ordered by attribute code', function () {
    $combinations = VariantMatrix::combinations([
        variantOption('motif', 20, 'BTK'),
        variantOption('size', 1, 'L'),
        variantOption('color', 10, 'HTM'),
        variantOption('bahan', 30, 'KTN'),
    ]);

    expect(comboCodes($combinations))->toBe(['HTM-L-KTN-BTK']);
});

it('supports a single attribute, e.g. bags with color only', function () {
    expect(comboCodes(VariantMatrix::combinations([variantOption('color', 10, 'HTM'), variantOption('color', 11, 'CKL')])))
        ->toBe(['HTM', 'CKL']);
});

it('returns no combinations when no option is given', function () {
    expect(VariantMatrix::combinations([]))->toBe([]);
});

it('ignores duplicate options', function () {
    expect(comboCodes(VariantMatrix::combinations([variantOption('size', 1, 'S'), variantOption('size', 1, 'S')])))
        ->toBe(['S']);
});
