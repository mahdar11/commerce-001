<?php

declare(strict_types=1);

use Modules\Catalog\Domain\Enums\ActivationRequirement;
use Modules\Catalog\Domain\Services\ProductActivationRules;
use Modules\Catalog\Domain\ValueObjects\ProductActivationFacts;

function activationFacts(bool $variant = true, int $photos = 1, bool $category = true, bool $chartRequired = true, bool $chart = true): ProductActivationFacts
{
    return new ProductActivationFacts(
        hasActiveVariant: $variant,
        photoCount: $photos,
        hasCategory: $category,
        sizeChartRequired: $chartRequired,
        hasSizeChart: $chart,
    );
}

it('allows a complete product (FSD §2)', function () {
    expect(ProductActivationRules::missing(activationFacts()))->toBe([]);
});

it('lists every missing requirement at once', function () {
    expect(ProductActivationRules::missing(activationFacts(variant: false, photos: 0, category: false, chart: false)))->toBe([
        ActivationRequirement::ActiveVariant,
        ActivationRequirement::Photo,
        ActivationRequirement::Category,
        ActivationRequirement::SizeChart,
    ]);
});

it('does not ask for a size chart when the category does not need one (bags)', function () {
    expect(ProductActivationRules::missing(activationFacts(chartRequired: false, chart: false)))->toBe([]);
});

it('gives each requirement a message for the admin', function () {
    foreach (ActivationRequirement::cases() as $requirement) {
        expect($requirement->label())->not->toBe('');
    }
});
