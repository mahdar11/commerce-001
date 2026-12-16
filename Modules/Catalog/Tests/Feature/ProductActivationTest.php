<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Catalog\Domain\Enums\ActivationRequirement;
use Modules\Catalog\Domain\Exceptions\InvalidStatusTransition;
use Modules\Catalog\Domain\Exceptions\ProductCannotBeActivated;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\SizeChart;
use Modules\Catalog\Infrastructure\Services\ProductActivator;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(fn () => $this->activator = app(ProductActivator::class));
afterEach(fn () => Carbon::setTestNow());

function draftProduct(array $attributes = []): Product
{
    return Product::factory()->create(['status' => 'draft', ...$attributes]);
}

function makeReady(Product $product, bool $withChart = true): Product
{
    ProductVariant::factory()->for($product)->create(['status' => 'active']);
    ProductImage::factory()->for($product)->create();

    if ($withChart) {
        $product->update(['size_chart_id' => SizeChart::factory()->create()->id]);
    }

    return $product;
}

it('activates a complete product and stamps published_at (FSD §2)', function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $product = makeReady(draftProduct(['category_id' => Category::factory()->create()->id]));

    $this->activator->activate($product->id);

    $product->refresh();
    expect($product->status)->toBe('active')
        ->and($product->published_at?->toDateTimeString())->toBe('2026-12-10 09:00:00');
});

it('refuses an incomplete product, lists what is missing, and keeps it draft', function () {
    $product = draftProduct();

    try {
        $this->activator->activate($product->id);
        $this->fail('Produk tidak lengkap seharusnya ditolak.');
    } catch (ProductCannotBeActivated $e) {
        expect($e->missing)->toBe([
            ActivationRequirement::ActiveVariant,
            ActivationRequirement::Photo,
            ActivationRequirement::Category,
            ActivationRequirement::SizeChart,
        ]);
    }

    expect($product->refresh()->status)->toBe('draft')
        ->and($product->published_at)->toBeNull();
});

it('activates a bag without a size chart', function () {
    $bags = Category::factory()->create(['slug' => 'tas', 'requires_size_chart' => false]);
    $tote = Category::factory()->create(['slug' => 'tote', 'parent_id' => $bags->id]);
    $product = makeReady(draftProduct(['category_id' => $tote->id]), withChart: false);

    $this->activator->activate($product->id);

    expect($product->refresh()->status)->toBe('active');
});

it('does not count inactive or deleted variants as active', function () {
    $product = draftProduct(['category_id' => Category::factory()->create()->id]);
    ProductImage::factory()->for($product)->create();
    $product->update(['size_chart_id' => SizeChart::factory()->create()->id]);
    ProductVariant::factory()->for($product)->create(['status' => 'inactive']);
    ProductVariant::factory()->for($product)->create(['status' => 'active'])->delete();

    expect(fn () => $this->activator->activate($product->id))
        ->toThrow(fn (ProductCannotBeActivated $e) => expect($e->missing)->toBe([ActivationRequirement::ActiveVariant]));
});

it('does not activate a product that is already active', function () {
    $product = makeReady(draftProduct(['category_id' => Category::factory()->create()->id, 'status' => 'active']));

    $this->activator->activate($product->id);
})->throws(InvalidStatusTransition::class);

it('activates a deactivated product again and keeps its first publish date', function () {
    $published = Carbon::parse('2026-12-01 09:00:00');
    $product = makeReady(draftProduct(['category_id' => Category::factory()->create()->id, 'status' => 'archived', 'published_at' => $published]));

    $this->activator->activate($product->id);

    expect($product->refresh()->status)->toBe('active')
        ->and($product->published_at?->equalTo($published))->toBeTrue();
});

it('checks the same requirements when a deactivated product is activated again', function () {
    $product = draftProduct(['category_id' => Category::factory()->create()->id, 'status' => 'archived']);

    expect(fn () => $this->activator->activate($product->id))->toThrow(ProductCannotBeActivated::class);
    expect($product->refresh()->status)->toBe('archived');
});
