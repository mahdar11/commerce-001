<?php

use Modules\SharedKernel\Domain\ValueObjects\Money;

it('formats IDR amounts with dot as the thousand separator', function () {
    expect(Money::of(149000)->format())->toBe('Rp149.000');
});

it('rejects negative amounts', function () {
    expect(fn () => Money::of(-1))->toThrow(InvalidArgumentException::class);
});

it('adds and multiplies amounts without mutating the originals', function () {
    $price = Money::of(120000);

    $total = $price->times(3)->add(Money::of(5000));

    expect($total->amount)->toBe(365000)
        ->and($price->amount)->toBe(120000);
});

it('refuses a subtraction that would go below zero', function () {
    expect(fn () => Money::of(100)->minus(Money::of(200)))
        ->toThrow(InvalidArgumentException::class);
});
