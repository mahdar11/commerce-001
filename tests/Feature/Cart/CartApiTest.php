<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

// Request JSON di test hanya membawa cookie (cart_token) bila withCredentials aktif, sama seperti fetch di browser.
beforeEach(fn () => $this->withCredentials());

/** Token tamu dari cookie respons (sudah didekripsi). */
function cartToken(TestResponse $response): string
{
    $cookie = $response->getCookie('cart_token');
    expect($cookie)->not->toBeNull('Cookie cart_token tidak dikirim.');

    return (string) $cookie?->getValue();
}

describe('guest cart', function () {
    it('creates a cart on the first add and remembers it in an http-only cookie for 30 days (FR-09)', function () {
        $variant = sellableVariant();

        $response = $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 2])
            ->assertCreated()
            ->assertJsonPath('items.0.variant_id', $variant->id)
            ->assertJsonPath('items.0.qty', 2)
            ->assertJsonPath('items.0.unit_price', 150_000)
            ->assertJsonPath('items.0.line_total', 300_000)
            ->assertJsonPath('subtotal', 300_000)
            ->assertJsonPath('total_weight_g', 1000);

        $cookie = $response->getCookie('cart_token');
        expect($cookie->isHttpOnly())->toBeTrue()
            ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(29)->getTimestamp());

        // Token disimpan sebagai hash: bocornya tabel carts tidak membuka keranjang tamu.
        $token = cartToken($response);
        expect(DB::table('carts')->value('token'))->toBe(hash('sha256', $token));

        $this->withCookie('cart_token', $token)->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonCount(1, 'items');
    });

    it('shows an empty cart without creating one', function () {
        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('items', [])
            ->assertJsonPath('subtotal', 0)
            ->assertCookieMissing('cart_token');

        expect(DB::table('carts')->count())->toBe(0);
    });

    it('ignores an unknown or expired token', function () {
        $variant = sellableVariant();
        $token = cartToken($this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1]));

        $this->withCookie('cart_token', 'token-palsu')->getJson('/api/v1/cart')->assertJsonPath('items', []);

        $this->travel(31)->days();
        $this->withCookie('cart_token', $token)->getJson('/api/v1/cart')->assertJsonPath('items', []);
    });
});

describe('prices', function () {
    it('recomputes prices from the database and flags a changed price (FSD §3)', function () {
        $variant = sellableVariant(price: 150_000);
        $token = cartToken($this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 2]));

        $variant->update(['price' => 135_000]);

        $this->withCookie('cart_token', $token)->getJson('/api/v1/cart')
            ->assertJsonPath('items.0.unit_price', 135_000)
            ->assertJsonPath('items.0.added_unit_price', 150_000)
            ->assertJsonPath('items.0.price_changed', true)
            ->assertJsonPath('subtotal', 270_000);
    });

    it('ignores prices sent by the client (AC-03)', function () {
        $variant = sellableVariant(price: 150_000);

        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 1, 'price' => 1])
            ->assertJsonPath('items.0.unit_price', 150_000)
            ->assertJsonPath('items.0.added_unit_price', 150_000);
    });
});

describe('limits and stock', function () {
    it('adds to the existing line and refuses more than 10 of one variant', function () {
        $variant = sellableVariant(available: 50);
        $token = cartToken($this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 6]));

        $this->withCookie('cart_token', $token)->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 4])
            ->assertOk()
            ->assertJsonPath('items.0.qty', 10);

        $this->withCookie('cart_token', $token)->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qty' => 'Maksimal 10 per varian; sudah ada 10 di keranjang.']);
    });

    it('refuses more than the available stock', function () {
        $variant = sellableVariant(available: 3);
        InventoryStock::whereKey($variant->id)->update(['reserved' => 1]);

        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qty' => 'Stok tersisa 2.']);
    });

    it('refuses a variant that cannot be bought', function (Closure $variant) {
        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant()->id, 'qty' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['variant_id' => 'Varian ini tidak tersedia.']);

        expect(DB::table('cart_items')->count())->toBe(0);
    })->with([
        'inactive variant' => [fn () => tap(sellableVariant())->update(['status' => 'inactive'])],
        'draft product' => [fn () => sellableVariant(product: ['status' => 'draft'])],
        'archived product' => [fn () => sellableVariant(product: ['status' => 'archived'])],
        'deleted variant' => [fn () => tap(sellableVariant())->delete()],
    ]);

    it('validates the input', function (array $input, string $field) {
        $this->postJson('/api/v1/cart/items', $input)->assertUnprocessable()->assertJsonValidationErrors($field);
    })->with([
        'no variant' => [['qty' => 1], 'variant_id'],
        'unknown variant' => [['variant_id' => 999999, 'qty' => 1], 'variant_id'],
        'zero qty' => [['variant_id' => 1, 'qty' => 0], 'qty'],
        'qty above 10' => [['variant_id' => 1, 'qty' => 11], 'qty'],
    ]);

    it('keeps at most 50 lines in a cart', function () {
        $customer = Customer::factory()->create();
        $variants = collect(range(1, 51))->map(fn () => sellableVariant());

        foreach ($variants->take(50) as $variant) {
            $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1])->assertSuccessful();
        }

        $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variants->last()->id, 'qty' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['variant_id' => 'Keranjang maksimal 50 jenis barang.']);
    });

    it('flags lines that can no longer be bought and leaves them out of the subtotal', function () {
        $customer = Customer::factory()->create();
        [$ok, $soldOut, $short, $gone] = [sellableVariant(), sellableVariant(), sellableVariant(), sellableVariant()];
        foreach ([$ok, $soldOut, $short, $gone] as $variant) {
            $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 2]);
        }

        InventoryStock::whereKey($soldOut->id)->update(['on_hand' => 0]);
        InventoryStock::whereKey($short->id)->update(['on_hand' => 1]);
        $gone->product->update(['status' => 'archived']);

        $response = $this->actingAs($customer, 'web')->getJson('/api/v1/cart')->assertOk();

        expect(collect($response->json('items'))->pluck('status', 'variant_id')->all())->toBe([
            $ok->id => 'ok',
            $soldOut->id => 'out_of_stock',
            $short->id => 'insufficient_stock',
            $gone->id => 'unavailable',
        ]);
        $response->assertJsonPath('subtotal', 300_000)
            ->assertJsonPath('checkout_ready', false)
            ->assertJsonPath('items.2.available', 1);
    });
});

describe('editing lines', function () {
    it('changes the quantity and removes a line', function () {
        $variant = sellableVariant();
        $response = $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1]);
        $token = cartToken($response);
        $itemId = $response->json('items.0.id');

        $this->withCookie('cart_token', $token)->patchJson("/api/v1/cart/items/{$itemId}", ['qty' => 4])
            ->assertOk()
            ->assertJsonPath('items.0.qty', 4);

        $this->withCookie('cart_token', $token)->deleteJson("/api/v1/cart/items/{$itemId}")
            ->assertOk()
            ->assertJsonPath('items', []);
    });

    it('refuses a new quantity above the stock', function () {
        $customer = Customer::factory()->create();
        $variant = sellableVariant(available: 2);
        $itemId = $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1])->json('items.0.id');

        $this->actingAs($customer, 'web')->patchJson("/api/v1/cart/items/{$itemId}", ['qty' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qty' => 'Stok tersisa 2.']);
    });

    it('returns 404 for a line in someone else\'s cart', function () {
        $variant = sellableVariant();
        $victim = Customer::factory()->create();
        $itemId = $this->actingAs($victim, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1])->json('items.0.id');

        $attacker = Customer::factory()->create();
        $this->actingAs($attacker, 'web')->patchJson("/api/v1/cart/items/{$itemId}", ['qty' => 5])->assertNotFound();
        $this->actingAs($attacker, 'web')->deleteJson("/api/v1/cart/items/{$itemId}")->assertNotFound();
        auth('web')->logout();
        $this->deleteJson("/api/v1/cart/items/{$itemId}")->assertNotFound();

        expect(DB::table('cart_items')->value('qty'))->toBe(1);
    });
});

it('keeps a member cart on the customer without a cookie', function () {
    $customer = Customer::factory()->create();
    $variant = sellableVariant();

    $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1])
        ->assertCookieMissing('cart_token');

    expect(DB::table('carts')->where('customer_id', $customer->id)->whereNull('token')->exists())->toBeTrue();
    $this->actingAs($customer, 'web')->getJson('/api/v1/cart')->assertJsonCount(1, 'items');
});

it('lets the database refuse a second cart for the same customer and quantities outside 1..10', function () {
    $customer = Customer::factory()->create();
    $cartId = DB::table('carts')->insertGetId(['customer_id' => $customer->id, 'created_at' => now(), 'updated_at' => now()]);
    $variant = ProductVariant::factory()->create();

    // Tiap percobaan di savepoint sendiri: setelah error, PostgreSQL membatalkan sisa transaksi test.
    $attempt = fn (Closure $insert) => fn () => DB::transaction($insert);

    expect($attempt(fn () => DB::table('carts')->insert(['customer_id' => $customer->id, 'created_at' => now(), 'updated_at' => now()])))
        ->toThrow(QueryException::class, 'carts_one_per_customer')
        ->and($attempt(fn () => DB::table('cart_items')->insert(['cart_id' => $cartId, 'variant_id' => $variant->id, 'qty' => 11, 'added_unit_price' => 1])))
        ->toThrow(QueryException::class, 'cart_items_qty_check')
        ->and($attempt(fn () => DB::table('carts')->insert(['created_at' => now(), 'updated_at' => now()])))
        ->toThrow(QueryException::class, 'carts_has_owner');
});
