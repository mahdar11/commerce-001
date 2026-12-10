<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

// Request JSON di test hanya membawa cookie (cart_token) bila withCredentials aktif, sama seperti fetch di browser.
beforeEach(fn () => $this->withCredentials());

/** Isi keranjang tamu lewat API dan kembalikan token cookie-nya. */
function guestCartWith(array $lines): string
{
    $token = null;

    foreach ($lines as [$variant, $qty]) {
        $request = $token === null ? test() : test()->withCookie('cart_token', $token);
        $response = $request->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => $qty])->assertSuccessful();
        $token ??= (string) $response->getCookie('cart_token')?->getValue();
    }

    return (string) $token;
}

it('merges the guest cart into the member cart on login (AC-15)', function () {
    $customer = Customer::factory()->create(['email' => 'siti@example.com', 'password' => 'rahasia-123']);
    [$shared, $guestOnly] = [sellableVariant(available: 20), sellableVariant(available: 20)];

    $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $shared->id, 'qty' => 3]);
    auth('web')->logout();

    $token = guestCartWith([[$shared, 2], [$guestOnly, 1]]);

    $this->withCookie('cart_token', $token)
        ->post('/login', ['email' => 'siti@example.com', 'password' => 'rahasia-123'])
        ->assertRedirect()
        ->assertCookieExpired('cart_token');

    $this->actingAs($customer, 'web')->getJson('/api/v1/cart')
        ->assertJsonCount(2, 'items')
        ->assertJsonPath('items.0.variant_id', $shared->id)
        ->assertJsonPath('items.0.qty', 5)
        ->assertJsonPath('items.1.variant_id', $guestOnly->id)
        ->assertJsonPath('items.1.qty', 1);

    expect(DB::table('carts')->count())->toBe(1);
});

it('caps merged quantities at the stock and at 10 per variant', function () {
    $customer = Customer::factory()->create(['email' => 'siti@example.com', 'password' => 'rahasia-123']);
    [$scarce, $popular] = [sellableVariant(available: 4), sellableVariant(available: 50)];

    $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $scarce->id, 'qty' => 3]);
    $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $popular->id, 'qty' => 7]);
    auth('web')->logout();

    $token = guestCartWith([[$scarce, 3], [$popular, 6]]);

    $this->withCookie('cart_token', $token)->post('/login', ['email' => 'siti@example.com', 'password' => 'rahasia-123']);

    $this->actingAs($customer, 'web')->getJson('/api/v1/cart')
        ->assertJsonPath('items.0.qty', 4)
        ->assertJsonPath('items.1.qty', 10);
});

it('merges on registration too, and skips lines that can no longer be bought', function () {
    [$ok, $gone] = [sellableVariant(), sellableVariant()];
    $token = guestCartWith([[$ok, 2], [$gone, 1]]);
    $gone->update(['status' => 'inactive']);

    $this->withCookie('cart_token', $token)->post('/register', [
        'name' => 'Siti', 'email' => 'siti@example.com', 'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123',
    ])->assertRedirect();

    $customer = Customer::sole();
    $this->actingAs($customer, 'web')->getJson('/api/v1/cart')
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.variant_id', $ok->id);
});

it('keeps a sold-out line as one flagged piece instead of dropping it', function () {
    $customer = Customer::factory()->create(['email' => 'siti@example.com', 'password' => 'rahasia-123']);
    $variant = sellableVariant(available: 5);
    $token = guestCartWith([[$variant, 2]]);
    InventoryStock::whereKey($variant->id)->update(['on_hand' => 0]);

    $this->withCookie('cart_token', $token)->post('/login', ['email' => 'siti@example.com', 'password' => 'rahasia-123']);

    $this->actingAs($customer, 'web')->getJson('/api/v1/cart')
        ->assertJsonPath('items.0.qty', 1)
        ->assertJsonPath('items.0.status', 'out_of_stock');
});

it('prunes guest carts that expired, keeping member carts (FSD §9)', function () {
    $customer = Customer::factory()->create();
    $variant = sellableVariant();
    $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1]);
    auth('web')->logout();
    guestCartWith([[$variant, 1]]);

    $this->travel(31)->days();
    guestCartWith([[$variant, 1]]);

    $this->artisan('cart:prune-expired')->assertSuccessful();

    expect(DB::table('carts')->whereNotNull('customer_id')->count())->toBe(1)
        ->and(DB::table('carts')->whereNull('customer_id')->count())->toBe(1)
        ->and(DB::table('cart_items')->count())->toBe(2);
});
