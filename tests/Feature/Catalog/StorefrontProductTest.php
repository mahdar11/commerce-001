<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Domain\ValueObjects\SizeChartTable;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\SizeChart;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\ResellerApplication;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

/**
 * Gamis aktif: Hitam S/M dan Navy S, retail Rp150.000 (Navy S dicoret dari Rp180.000),
 * tier reseller Rp120.000 (≥1) dan Rp110.000 (≥12). Varian Navy M nonaktif.
 *
 * @return array{product: Product, variants: array<string, ProductVariant>, values: array<string, int>}
 */
function storefrontGamis(): array
{
    $size = Attribute::factory()->create(['code' => 'size', 'name' => 'Ukuran']);
    $color = Attribute::factory()->create(['code' => 'color', 'name' => 'Warna', 'type' => 'swatch']);
    $values = [
        'S' => AttributeValue::factory()->for($size)->create(['value' => 'S', 'label' => 'S', 'sort_order' => 1])->id,
        'M' => AttributeValue::factory()->for($size)->create(['value' => 'M', 'label' => 'M', 'sort_order' => 2])->id,
        'XL' => AttributeValue::factory()->for($size)->create(['value' => 'XL', 'label' => 'XL', 'sort_order' => 4])->id,
        'HTM' => AttributeValue::factory()->for($color)->create(['value' => 'HTM', 'label' => 'Hitam', 'hex_color' => '#111111', 'sort_order' => 1])->id,
        'NVY' => AttributeValue::factory()->for($color)->create(['value' => 'NVY', 'label' => 'Navy', 'hex_color' => '#1f2a44', 'sort_order' => 2])->id,
    ];

    $chart = SizeChart::fromTable('Gamis', SizeChartTable::from(['Ukuran', 'Lingkar dada'], [['S', '96'], ['M', '100']]));
    $product = Product::factory()->create(['name' => 'Gamis Katun', 'slug' => 'gamis-katun', 'status' => 'active', 'code' => 'GMS-0001', 'size_chart_id' => $chart->id]);

    $make = function (string $color, string $size, array $attributes, int $onHand) use ($product, $values): ProductVariant {
        $variant = ProductVariant::factory()->for($product)->create([
            'sku' => "GMS-0001-{$color}-{$size}", 'price' => 150_000, 'weight_g' => 500, 'status' => 'active', ...$attributes,
        ]);
        $variant->attributeValues()->attach([
            $values[$color] => ['attribute_id' => AttributeValue::find($values[$color])->attribute_id],
            $values[$size] => ['attribute_id' => AttributeValue::find($values[$size])->attribute_id],
        ]);
        InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => $onHand, 'reserved' => 0]);
        resellerTiers($variant, [1 => 120_000, 12 => 110_000]);

        return $variant;
    };

    $variants = [
        'HTM-S' => $make('HTM', 'S', [], 5),
        'HTM-M' => $make('HTM', 'M', [], 0),
        'NVY-S' => $make('NVY', 'S', ['compare_at_price' => 180_000], 2),
        'NVY-M' => $make('NVY', 'M', ['status' => 'inactive'], 9),
    ];

    return ['product' => $product, 'variants' => $variants, 'values' => $values];
}

it('shows an active product on the storefront page', function () {
    Product::factory()->create(['name' => 'Mukena Hitam', 'slug' => 'mukena-hitam', 'status' => 'active']);

    $this->get('/p/mukena-hitam')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Product/Show')
            ->where('product.slug', 'mukena-hitam'));
});

it('hides a draft product from the storefront with 404 (AC-12)', function () {
    Product::factory()->create(['slug' => 'mukena-draft', 'status' => 'draft']);

    $this->get('/p/mukena-draft')->assertNotFound();
});

it('hides an archived product from the storefront with 404', function () {
    Product::factory()->create(['slug' => 'mukena-lama', 'status' => 'archived']);

    $this->get('/p/mukena-lama')->assertNotFound();
});

describe('product page data (FR-05, FR-06)', function () {
    it('lists the buyable variants with retail price, struck-through price and available stock', function () {
        ['variants' => $v, 'values' => $values] = storefrontGamis();
        InventoryStock::where('variant_id', $v['HTM-S']->id)->update(['reserved' => 2]);

        $this->get('/p/gamis-katun')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('product', ['name' => 'Gamis Katun', 'slug' => 'gamis-katun', 'brand' => null, 'tags' => []])
            ->where('price_group', 'retail')
            ->where('max_qty', 10)
            ->has('variants', 3)
            ->where('variants.0', [
                'id' => $v['HTM-S']->id, 'sku' => 'GMS-0001-HTM-S', 'label' => 'Hitam / S',
                'value_ids' => [$values['HTM'], $values['S']],
                'price' => 150_000, 'compare_at_price' => null, 'available' => 3, 'tiers' => [],
            ])
            ->where('variants.1.available', 0)
            ->where('variants.2.compare_at_price', 180_000));
    });

    it('offers only the size and color values that buyable variants use, in display order', function () {
        ['values' => $values] = storefrontGamis();

        $this->get('/p/gamis-katun')->assertInertia(fn (Assert $page) => $page
            ->where('options', [
                ['code' => 'color', 'name' => 'Warna', 'type' => 'swatch', 'values' => [
                    ['id' => $values['HTM'], 'label' => 'Hitam', 'hex_color' => '#111111'],
                    ['id' => $values['NVY'], 'label' => 'Navy', 'hex_color' => '#1f2a44'],
                ]],
                ['code' => 'size', 'name' => 'Ukuran', 'type' => 'select', 'values' => [
                    ['id' => $values['S'], 'label' => 'S', 'hex_color' => null],
                    ['id' => $values['M'], 'label' => 'M', 'hex_color' => null],
                ]],
            ]));
    });

    it('sends the photos with their variant and the size chart', function () {
        ['product' => $product, 'variants' => $v] = storefrontGamis();
        ProductImage::factory()->for($product)->create(['path' => 'products/1/depan.webp', 'alt' => 'Tampak depan', 'sort_order' => 1]);
        ProductImage::factory()->for($product)->create(['path' => 'products/1/navy.webp', 'alt' => 'Navy', 'sort_order' => 2, 'variant_id' => $v['NVY-S']->id]);

        $this->get('/p/gamis-katun')->assertInertia(fn (Assert $page) => $page
            ->where('images', [
                ['url' => Storage::disk('public')->url('products/1/depan.webp'), 'thumb_url' => Storage::disk('public')->url('products/1/depan.webp'), 'alt' => 'Tampak depan', 'variant_id' => null],
                ['url' => Storage::disk('public')->url('products/1/navy.webp'), 'thumb_url' => Storage::disk('public')->url('products/1/navy.webp'), 'alt' => 'Navy', 'variant_id' => $v['NVY-S']->id],
            ])
            ->where('size_chart', ['name' => 'Gamis', 'unit' => 'cm', 'columns' => ['Ukuran', 'Lingkar dada'], 'rows' => [['S', '96'], ['M', '100']]]));
    });
});

describe('reseller prices on the product page (FR-21)', function () {
    it('shows an active reseller the reseller price and the tier table', function () {
        storefrontGamis();

        $this->actingAs(Customer::factory()->reseller()->create(), 'web')
            ->get('/p/gamis-katun')->assertInertia(fn (Assert $page) => $page
            ->where('price_group', 'reseller')
            ->where('variants.0.price', 120_000)
            ->where('variants.0.tiers', [['min_qty' => 1, 'price' => 120_000], ['min_qty' => 12, 'price' => 110_000]]));
    });

    it('never sends reseller prices to anyone else (AC-14)', function (Closure $viewer) {
        storefrontGamis();
        $customer = $viewer();
        if ($customer !== null) {
            $this->actingAs($customer, 'web');
        }

        $response = $this->get('/p/gamis-katun')->assertInertia(fn (Assert $page) => $page
            ->where('price_group', 'retail')
            ->where('variants.0.price', 150_000)
            ->where('variants.0.tiers', []));

        expect($response->getContent())->not->toContain('120000')->not->toContain('110000');
    })->with([
        'guest' => [fn () => null],
        'retail customer' => [fn () => Customer::factory()->create()],
        'pending applicant' => [fn () => ResellerApplication::factory()->create()->customer],
    ]);
});
