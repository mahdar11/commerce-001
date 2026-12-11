<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\WishlistItem;

afterEach(fn () => Carbon::setTestNow());

function wishedProduct(string $slug, int $price = 150_000, int $stock = 5, string $status = 'active'): ProductVariant
{
    $variant = sellableVariant($stock, $price, ['slug' => $slug, 'name' => ucwords(str_replace('-', ' ', $slug))]);
    if ($status !== 'active') {
        Product::query()->whereKey($variant->product_id)->update(['status' => $status]);
    }

    return $variant;
}

function saveToWishlist(Customer $customer, string $slug): TestResponse
{
    return test()->actingAs($customer, 'web')->postJson('/api/v1/wishlist', ['product' => $slug]);
}

describe('saving products (FR-03)', function () {
    it('saves a product once, however often the buyer taps', function () {
        $customer = Customer::factory()->create();
        wishedProduct('gamis-katun');

        saveToWishlist($customer, 'gamis-katun')->assertCreated()->assertJson(['data' => ['saved' => true, 'count' => 1]]);
        saveToWishlist($customer, 'gamis-katun')->assertOk()->assertJson(['data' => ['saved' => true, 'count' => 1]]);

        expect(WishlistItem::where('customer_id', $customer->id)->count())->toBe(1);
    });

    it('tells the product page whether the buyer saved it', function () {
        $customer = Customer::factory()->create();
        wishedProduct('gamis-katun');

        $this->get('/p/gamis-katun')->assertInertia(fn (Assert $page) => $page->where('wishlisted', null));
        $this->actingAs($customer, 'web')->get('/p/gamis-katun')->assertInertia(fn (Assert $page) => $page->where('wishlisted', false));

        saveToWishlist($customer, 'gamis-katun')->assertCreated();

        $this->actingAs($customer, 'web')->get('/p/gamis-katun')->assertInertia(fn (Assert $page) => $page->where('wishlisted', true));
    });

    it('refuses products that cannot be bought or do not exist', function (string $status) {
        wishedProduct('gamis-lama', status: $status);

        saveToWishlist(Customer::factory()->create(), 'gamis-lama')->assertNotFound();
        saveToWishlist(Customer::factory()->create(), 'tidak-ada')->assertNotFound();
        expect(WishlistItem::count())->toBe(0);
    })->with(['draft', 'archived']);

    it('validates the product field', function (mixed $product) {
        $this->actingAs(Customer::factory()->create(), 'web')->postJson('/api/v1/wishlist', ['product' => $product])
            ->assertStatus(422)->assertJsonValidationErrors('product');
    })->with(['missing' => [null], 'not a slug' => ['../admin'], 'array' => [['a']]]);

    it('holds at most 100 products', function () {
        $customer = Customer::factory()->create();
        $ids = Product::factory()->count(100)->create(['status' => 'active'])->pluck('id');
        WishlistItem::insert($ids->map(fn (int $id) => ['customer_id' => $customer->id, 'product_id' => $id, 'created_at' => now()])->all());
        wishedProduct('gamis-katun');

        saveToWishlist($customer, 'gamis-katun')->assertStatus(422)
            ->assertJsonPath('errors.product.0', 'Wishlist sudah berisi 100 produk. Hapus beberapa dulu.');
    });

    it('removes a product, and removing again is fine', function () {
        $customer = Customer::factory()->create();
        wishedProduct('gamis-katun');
        saveToWishlist($customer, 'gamis-katun')->assertCreated();

        $this->actingAs($customer, 'web')->deleteJson('/api/v1/wishlist/gamis-katun')->assertOk()->assertJson(['data' => ['saved' => false, 'count' => 0]]);
        $this->actingAs($customer, 'web')->deleteJson('/api/v1/wishlist/gamis-katun')->assertOk();

        expect(WishlistItem::count())->toBe(0);
    });

    it("never touches another buyer's wishlist", function () {
        [$siti, $rina] = [Customer::factory()->create(), Customer::factory()->create()];
        wishedProduct('gamis-katun');
        saveToWishlist($siti, 'gamis-katun')->assertCreated();

        $this->actingAs($rina, 'web')->deleteJson('/api/v1/wishlist/gamis-katun')->assertOk()->assertJsonPath('data.count', 0);
        $this->actingAs($rina, 'web')->get('/account/wishlist')->assertInertia(fn (Assert $page) => $page->has('products', 0));

        expect(WishlistItem::where('customer_id', $siti->id)->count())->toBe(1);
    });

    it('turns guests away from the API', function () {
        wishedProduct('gamis-katun');

        $this->postJson('/api/v1/wishlist', ['product' => 'gamis-katun'])->assertUnauthorized();
        $this->deleteJson('/api/v1/wishlist/gamis-katun')->assertUnauthorized();
    });
});

describe('wishlist page', function () {
    it('lists saved products newest first with the price for this account', function () {
        $reseller = Customer::factory()->reseller()->create();
        resellerTiers(wishedProduct('gamis-katun', 150_000), [1 => 120_000]);
        wishedProduct('kemeja-linen', 200_000, stock: 0);

        Carbon::setTestNow('2026-12-10 03:00:00');
        saveToWishlist($reseller, 'gamis-katun')->assertCreated();
        Carbon::setTestNow('2026-12-10 04:00:00');
        saveToWishlist($reseller, 'kemeja-linen')->assertCreated();

        $this->actingAs($reseller, 'web')->get('/account/wishlist')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Wishlist/Index')
                ->has('products', 2)
                ->where('products.0.slug', 'kemeja-linen')
                ->where('products.0.in_stock', false)
                ->where('products.1.slug', 'gamis-katun')
                ->where('products.1.price', 120_000)
                ->where('price_group', 'reseller')
                ->where('limit', 100));
    });

    it('hides products that are no longer sold but keeps them saved', function () {
        $customer = Customer::factory()->create();
        $variant = wishedProduct('gamis-katun');
        saveToWishlist($customer, 'gamis-katun')->assertCreated();
        Product::query()->whereKey($variant->product_id)->update(['status' => 'archived']);

        $this->actingAs($customer, 'web')->get('/account/wishlist')->assertInertia(fn (Assert $page) => $page->has('products', 0));
        expect(WishlistItem::count())->toBe(1);

        Product::query()->whereKey($variant->product_id)->update(['status' => 'active']);
        $this->actingAs($customer, 'web')->get('/account/wishlist')->assertInertia(fn (Assert $page) => $page->has('products', 1));
    });

    it('sends guests to log in', function () {
        $this->get('/account/wishlist')->assertRedirect('/login');
    });

    it('brings a guest back to the product after logging in to save it', function () {
        wishedProduct('gamis-katun');
        $customer = Customer::factory()->create(['email' => 'siti@example.test', 'password' => 'rahasia-sekali-123']);

        $this->get('/p/gamis-katun/save')->assertRedirect('/login');
        $this->post('/login', ['email' => 'siti@example.test', 'password' => 'rahasia-sekali-123'])->assertRedirect(url('/p/gamis-katun'));

        expect(auth('web')->id())->toBe($customer->id);
    });

    it('does not let the login detour point anywhere else', function () {
        $this->get('/p/tidak-ada/save')->assertNotFound();
        $this->get('/p/https%3A%2F%2Fevil.test/save')->assertNotFound();
    });
});
