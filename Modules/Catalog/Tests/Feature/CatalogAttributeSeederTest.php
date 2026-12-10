<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Modules\Catalog\Database\Seeders\CatalogAttributeSeeder;
use Modules\Catalog\Domain\ValueObjects\Sku;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

it('seeds size and color values that are valid sku segments', function () {
    $this->seed(CatalogAttributeSeeder::class);

    expect(Attribute::orderBy('code')->pluck('code')->all())->toBe(['color', 'size']);

    $sizes = AttributeValue::whereHas('attribute', fn ($q) => $q->where('code', 'size'))->orderBy('sort_order')->pluck('value')->all();
    expect($sizes)->toContain('S', 'M', 'L', 'XL', 'ALL', '36', '45')
        ->and(array_search('XS', $sizes, true))->toBeLessThan(array_search('XXL', $sizes, true));

    AttributeValue::all()->each(fn (AttributeValue $v) => expect(Sku::compose('X', [$v->value])->value)->toBe("X-{$v->value}"));

    expect(AttributeValue::whereHas('attribute', fn ($q) => $q->where('code', 'color'))->whereNull('hex_color')->count())->toBe(0);
});

it('can run again without duplicating or overwriting edited labels', function () {
    $this->seed(CatalogAttributeSeeder::class);
    $count = AttributeValue::count();
    AttributeValue::where('value', 'HTM')->update(['label' => 'Hitam Pekat']);

    $this->seed(CatalogAttributeSeeder::class);

    expect(AttributeValue::count())->toBe($count)
        ->and(AttributeValue::where('value', 'HTM')->value('label'))->toBe('Hitam Pekat');
});

it('is part of the default database seeder', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Attribute::count())->toBe(2);
});
