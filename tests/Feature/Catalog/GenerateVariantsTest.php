<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Exceptions\InvalidVariantSelection;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Services\VariantGenerator;
use Modules\Catalog\Infrastructure\Services\VariantRemover;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\SharedKernel\Domain\ValueObjects\Money;

beforeEach(function () {
    $size = Attribute::factory()->create(['code' => 'size', 'name' => 'Ukuran']);
    $color = Attribute::factory()->create(['code' => 'color', 'name' => 'Warna', 'type' => 'swatch']);

    $this->size = collect(['S', 'M', 'L', 'XL'])->mapWithKeys(fn (string $code, int $i) => [
        $code => AttributeValue::factory()->for($size)->create(['value' => $code, 'label' => $code, 'sort_order' => $i])->id,
    ]);
    $this->color = collect(['HTM' => 'Hitam', 'NVY' => 'Navy'])->mapWithKeys(fn (string $label, string $code) => [
        $code => AttributeValue::factory()->for($color)->create(['value' => $code, 'label' => $label])->id,
    ]);

    $this->generator = app(VariantGenerator::class);
});

it('generates one sku per size × color combination with stock rows (FR-05)', function () {
    $product = Product::factory()->create(['code' => 'MKN-0012']);

    $ids = $this->generator->generate(
        $product->id,
        [$this->size['S'], $this->size['M'], $this->size['L'], $this->color['HTM'], $this->color['NVY']],
        Money::of(150_000),
        800,
    );

    expect($ids)->toHaveCount(6)
        ->and(ProductVariant::where('product_id', $product->id)->orderBy('id')->pluck('sku')->all())->toBe([
            'MKN-0012-HTM-S', 'MKN-0012-HTM-M', 'MKN-0012-HTM-L',
            'MKN-0012-NVY-S', 'MKN-0012-NVY-M', 'MKN-0012-NVY-L',
        ]);

    $variant = ProductVariant::findOrFail($ids[0]);
    expect($variant->price)->toBe(150_000)
        ->and($variant->weight_g)->toBe(800)
        ->and($variant->status)->toBe('active')
        ->and($variant->attributeValues()->orderBy('attribute_values.id')->pluck('value')->all())->toBe(['S', 'HTM']);

    $stocks = InventoryStock::whereIn('variant_id', $ids)->get();
    expect($stocks)->toHaveCount(6)
        ->and($stocks->every(fn (InventoryStock $s) => $s->on_hand === 0 && $s->reserved === 0))->toBeTrue();
});

it('brings a deleted combination back when it is generated again', function () {
    $product = Product::factory()->create(['code' => 'MKN-0012', 'status' => 'draft']);
    [$id] = $this->generator->generate($product->id, [$this->size['S'], $this->color['HTM']], Money::of(150_000), 800);
    ProductVariant::findOrFail($id)->update(['status' => 'inactive']);
    app(VariantRemover::class)->remove($id);

    $ids = $this->generator->generate($product->id, [$this->size['S'], $this->color['HTM']], Money::of(175_000), 900);

    $variant = ProductVariant::findOrFail($id);
    expect($ids)->toBe([$id])
        ->and(ProductVariant::withTrashed()->where('product_id', $product->id)->count())->toBe(1)
        ->and($variant->price)->toBe(175_000)
        ->and($variant->weight_g)->toBe(900)
        ->and($variant->status)->toBe('active')
        ->and(InventoryStock::find($id)?->on_hand)->toBe(0);
});

it('only creates the new combinations when run again with an extra size', function () {
    $product = Product::factory()->create(['code' => 'MKN-0012']);
    $colors = [$this->color['HTM'], $this->color['NVY']];

    $this->generator->generate($product->id, [$this->size['S'], ...$colors], Money::of(150_000), 800);
    $ids = $this->generator->generate($product->id, [$this->size['S'], $this->size['XL'], ...$colors], Money::of(160_000), 800);

    expect(ProductVariant::whereIn('id', $ids)->orderBy('id')->pluck('sku')->all())->toBe(['MKN-0012-HTM-XL', 'MKN-0012-NVY-XL'])
        ->and(ProductVariant::where('product_id', $product->id)->count())->toBe(4)
        ->and(ProductVariant::where('sku', 'MKN-0012-HTM-S')->value('price'))->toBe(150_000);
});

it('rejects a product without a product code', function () {
    $product = Product::factory()->create(['code' => null]);

    expect(fn () => $this->generator->generate($product->id, [$this->size['S']], Money::of(150_000), 800))
        ->toThrow(InvalidVariantSelection::class);

    expect(ProductVariant::count())->toBe(0);
});

it('rejects unknown attribute values and creates nothing', function () {
    $product = Product::factory()->create(['code' => 'MKN-0012']);

    expect(fn () => $this->generator->generate($product->id, [$this->size['S'], 999_999], Money::of(150_000), 800))
        ->toThrow(InvalidVariantSelection::class);

    expect(ProductVariant::count())->toBe(0);
});

it('rejects an empty selection and a non-positive weight', function (array $values, int $weight) {
    $product = Product::factory()->create(['code' => 'MKN-0012']);

    $this->generator->generate($product->id, $values, Money::of(150_000), $weight);
})->throws(InvalidVariantSelection::class)->with([
    'no values' => [[], 800],
    'zero weight' => [[1], 0],
]);

it('lets the database refuse two values of the same attribute on one variant', function () {
    $product = Product::factory()->create(['code' => 'MKN-0012']);
    [$id] = $this->generator->generate($product->id, [$this->size['S']], Money::of(150_000), 800);

    $sizeId = AttributeValue::findOrFail($this->size['M'])->attribute_id;

    expect(fn () => DB::table('variant_attribute_values')->insert([
        'variant_id' => $id, 'attribute_value_id' => $this->size['M'], 'attribute_id' => $sizeId,
    ]))->toThrow(QueryException::class);
});
