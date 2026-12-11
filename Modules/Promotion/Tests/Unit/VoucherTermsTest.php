<?php

declare(strict_types=1);

use Modules\Promotion\Domain\Enums\VoucherType;
use Modules\Promotion\Domain\ValueObjects\VoucherTerms;
use Modules\SharedKernel\Domain\ValueObjects\Money;

it('computes the discount: min(value, max discount, subtotal) in whole rupiah (FSD §3)', function (VoucherType $type, int $value, ?int $max, int $subtotal, int $expected) {
    expect((new VoucherTerms($type, $value, $max))->discount(Money::of($subtotal))->amount)->toBe($expected);
})->with([
    'fixed' => [VoucherType::Fixed, 20_000, null, 150_000, 20_000],
    'fixed above the subtotal' => [VoucherType::Fixed, 200_000, null, 150_000, 150_000],
    'percent' => [VoucherType::Percent, 10, null, 150_000, 15_000],
    'percent rounds down' => [VoucherType::Percent, 15, null, 99_999, 14_999],
    'percent capped' => [VoucherType::Percent, 50, 25_000, 150_000, 25_000],
    'percent under the cap' => [VoucherType::Percent, 10, 25_000, 150_000, 15_000],
    '100 percent' => [VoucherType::Percent, 100, null, 150_000, 150_000],
]);

it('refuses terms that make no sense', function (VoucherType $type, int $value, ?int $max) {
    new VoucherTerms($type, $value, $max);
})->with([
    'zero' => [VoucherType::Fixed, 0, null],
    'negative' => [VoucherType::Fixed, -1, null],
    'above 100 percent' => [VoucherType::Percent, 101, null],
    'zero cap' => [VoucherType::Percent, 10, 0],
])->throws(InvalidArgumentException::class);
