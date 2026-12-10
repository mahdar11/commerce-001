<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Domain\Contracts\PriceLine;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\UnitPrice;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Domain\Contracts\PriceGroups;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\ResellerApplication;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

/** Dua ukuran dari satu produk, retail Rp150.000, tier reseller Rp120.000 (≥1) dan Rp110.000 (≥12). */
function gamisSizes(): array
{
    $product = Product::factory()->create(['status' => 'active']);
    $sizes = collect(['S', 'M'])->map(function () use ($product) {
        $variant = ProductVariant::factory()->for($product)->create(['price' => 150_000, 'status' => 'active']);
        InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => 50, 'reserved' => 0]);
        resellerTiers($variant, [1 => 120_000, 12 => 110_000]);

        return $variant;
    });

    return $sizes->all();
}

/** @return array<int, UnitPrice> */
function pricesFor(array $lines, ?Customer $customer): array
{
    return app(PriceResolver::class)->unitPrices(
        array_map(fn (array $line) => new PriceLine($line[0]->id, $line[1]), $lines),
        $customer?->id,
    );
}

describe('price resolver', function () {
    it('gives a reseller the tier for the combined quantity of the product, mixing sizes (AC-13)', function () {
        [$s, $m] = gamisSizes();
        $reseller = Customer::factory()->reseller()->create();

        $prices = pricesFor([[$s, 5], [$m, 7]], $reseller);

        expect($prices[$s->id])->toBeInstanceOf(UnitPrice::class)
            ->and($prices[$s->id]->price->amount)->toBe(110_000)
            ->and($prices[$m->id]->price->amount)->toBe(110_000)
            ->and($prices[$s->id]->priceGroup)->toBe('reseller');
    });

    it('uses the lower tier below its minimum quantity', function () {
        [$s, $m] = gamisSizes();

        $prices = pricesFor([[$s, 5], [$m, 6]], Customer::factory()->reseller()->create());

        expect($prices[$s->id]->price->amount)->toBe(120_000)
            ->and($prices[$m->id]->price->amount)->toBe(120_000);
    });

    it('counts quantities per product, not across products', function () {
        [$s] = gamisSizes();
        [$other] = gamisSizes();

        $prices = pricesFor([[$s, 6], [$other, 6]], Customer::factory()->reseller()->create());

        expect($prices[$s->id]->price->amount)->toBe(120_000)
            ->and($prices[$other->id]->price->amount)->toBe(120_000);
    });

    it('gives retail prices to anyone who is not an active reseller (AC-14)', function (Closure $customer) {
        [$s, $m] = gamisSizes();

        $prices = pricesFor([[$s, 6], [$m, 6]], $customer());

        expect($prices[$s->id]->price->amount)->toBe(150_000)
            ->and($prices[$s->id]->priceGroup)->toBe('retail');
    })->with([
        'guest' => [fn () => null],
        'retail customer' => [fn () => Customer::factory()->create()],
        'pending applicant' => [fn () => ResellerApplication::factory()->create()->customer],
        'deleted reseller' => [fn () => tap(Customer::factory()->reseller()->create())->delete()],
    ]);

    it('falls back to retail when a reseller has no tier for the product or quantity', function () {
        $plain = sellableVariant(price: 99_000);
        $bulkOnly = sellableVariant(price: 150_000);
        resellerTiers($bulkOnly, [6 => 115_000]);

        $prices = pricesFor([[$plain, 3], [$bulkOnly, 3]], Customer::factory()->reseller()->create());

        expect($prices[$plain->id]->price->amount)->toBe(99_000)
            ->and($prices[$plain->id]->priceGroup)->toBe('retail')
            ->and($prices[$bulkOnly->id]->price->amount)->toBe(150_000);
    });

    it('never charges a reseller more than the retail price after retail drops', function () {
        [$s] = gamisSizes();
        $s->update(['price' => 100_000]);

        $prices = pricesFor([[$s, 1]], Customer::factory()->reseller()->create());

        expect($prices[$s->id]->price->amount)->toBe(100_000)
            ->and($prices[$s->id]->priceGroup)->toBe('retail');
    });
});

describe('cart', function () {
    beforeEach(fn () => $this->withCredentials());

    it('shows reseller tier prices in a reseller cart, and retail to a retail customer', function () {
        [$s, $m] = gamisSizes();
        $reseller = Customer::factory()->reseller()->create();
        $retail = Customer::factory()->create();

        foreach ([$reseller, $retail] as $customer) {
            $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $s->id, 'qty' => 6]);
            $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $m->id, 'qty' => 6]);
        }

        $this->actingAs($reseller, 'web')->getJson('/api/v1/cart')
            ->assertJsonPath('items.0.unit_price', 110_000)
            ->assertJsonPath('items.1.unit_price', 110_000)
            ->assertJsonPath('subtotal', 1_320_000);

        // Pembeli retail tidak menerima harga reseller (FSD §12).
        $retailCart = $this->actingAs($retail, 'web')->getJson('/api/v1/cart')
            ->assertJsonPath('items.0.unit_price', 150_000)
            ->assertJsonPath('subtotal', 1_800_000);
        expect($retailCart->getContent())->not->toContain('110000')->not->toContain('120000');
    });
});

it('tells other modules which price group a customer is in', function () {
    $groups = app(PriceGroups::class);
    $reseller = Customer::factory()->reseller()->create();

    expect($groups->forCustomer(null)->code)->toBe('retail')
        ->and($groups->forCustomer(null)->isDefault)->toBeTrue()
        ->and($groups->forCustomer(Customer::factory()->create()->id)->code)->toBe('retail')
        ->and($groups->forCustomer($reseller->id)->code)->toBe('reseller')
        ->and($groups->forCustomer(999_999)->code)->toBe('retail')
        ->and($groups->reseller()->name)->toBe('Reseller');
});

it('lets the database keep one price per tier and refuse invalid tiers', function () {
    $variant = ProductVariant::factory()->create();
    resellerTiers($variant, [1 => 120_000]);
    $attempt = fn (Closure $insert) => fn () => DB::transaction($insert);

    expect($attempt(fn () => resellerTiers($variant, [1 => 100_000])))
        ->toThrow(QueryException::class, 'variant_group_prices_tier_unique')
        ->and($attempt(fn () => resellerTiers($variant, [0 => 100_000])))
        ->toThrow(QueryException::class, 'variant_group_prices_min_qty_check')
        ->and($attempt(fn () => resellerTiers($variant, [5 => -1])))
        ->toThrow(QueryException::class, 'variant_group_prices_price_check');
});

it('leaves out of the price table a tier that costs more than retail', function () {
    $variant = sellableVariant(price: 100_000);
    resellerTiers($variant, [1 => 120_000, 6 => 95_000]);

    $table = app(PriceResolver::class)->priceTables([$variant->id], Customer::factory()->reseller()->create()->id)[$variant->id];

    expect($table->tiers)->toHaveCount(1)
        ->and($table->tiers[0]->minQty)->toBe(6)
        ->and($table->unitPriceFor(1)->amount)->toBe(100_000)
        ->and($table->unitPriceFor(6)->amount)->toBe(95_000)
        ->and($table->priceGroup)->toBe('reseller');
});
