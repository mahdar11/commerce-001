<?php

declare(strict_types=1);

use Modules\Catalog\Domain\ValueObjects\Sku;

it('composes sku as product code, then color, then size (FSD §2)', function () {
    expect(Sku::compose('MKN-0012', ['HTM', 'L'])->value)->toBe('MKN-0012-HTM-L');
});

it('rejects segments that are not uppercase letters or digits', function (string $segment) {
    Sku::compose('MKN-0012', [$segment]);
})->throws(InvalidArgumentException::class)->with(['htm', 'H T', 'HT-M', '']);

it('rejects an invalid product code', function () {
    Sku::compose('mkn 12', ['HTM']);
})->throws(InvalidArgumentException::class);

it('rejects a sku longer than 64 characters', function () {
    Sku::compose('MKN-0012', [str_repeat('A', 60)]);
})->throws(InvalidArgumentException::class);
