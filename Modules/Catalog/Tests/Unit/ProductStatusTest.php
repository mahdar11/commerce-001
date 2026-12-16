<?php

declare(strict_types=1);

use Modules\Catalog\Domain\Enums\ProductStatus;

it('follows draft → active ⇄ archived (FSD §2)', function (ProductStatus $from, ProductStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    [ProductStatus::Draft, ProductStatus::Active, true],
    [ProductStatus::Active, ProductStatus::Archived, true],
    [ProductStatus::Draft, ProductStatus::Archived, false],
    [ProductStatus::Active, ProductStatus::Draft, false],
    [ProductStatus::Active, ProductStatus::Active, false],
    [ProductStatus::Archived, ProductStatus::Active, true],
    [ProductStatus::Archived, ProductStatus::Archived, false],
    [ProductStatus::Archived, ProductStatus::Draft, false],
]);

it('calls an archived product inactive because it can be activated again', function () {
    expect(ProductStatus::Archived->label())->toBe('Nonaktif');
});
