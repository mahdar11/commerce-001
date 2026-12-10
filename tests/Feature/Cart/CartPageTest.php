<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

describe('cart page (FR-09)', function () {
    it('shows a guest the cart remembered in the cart_token cookie', function () {
        $variant = sellableVariant(price: 150_000);
        $token = $this->withCredentials()->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 2])
            ->getCookie('cart_token')?->getValue();

        $this->withCookie('cart_token', (string) $token)
            ->get('/cart')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cart/Show')
                ->where('cart.items.0.variant_id', $variant->id)
                ->where('cart.items.0.qty', 2)
                ->where('cart.subtotal', 300_000)
                ->where('cart.checkout_ready', true)
                ->where('max_qty', 10)
                ->where('auth.customer', null));
    });

    it('shows a signed-in buyer their own cart and name', function () {
        $customer = Customer::factory()->create(['name' => 'Siti Aminah']);
        addToCart($customer, sellableVariant(), 1);

        $this->actingAs($customer, 'web')
            ->get('/cart')
            ->assertInertia(fn (Assert $page) => $page
                ->has('cart.items', 1)
                ->where('auth.customer', ['name' => 'Siti Aminah']));
    });

    it('shows an empty cart to a new visitor without creating one', function () {
        $this->get('/cart')
            ->assertOk()
            ->assertCookieMissing('cart_token')
            ->assertInertia(fn (Assert $page) => $page
                ->where('cart.items', [])
                ->where('cart.checkout_ready', false));
    });

    it('marks a line whose stock ran out so it cannot go to checkout', function () {
        $customer = Customer::factory()->create();
        $variant = sellableVariant(available: 3);
        addToCart($customer, $variant, 2);
        InventoryStock::where('variant_id', $variant->id)->update(['reserved' => 3]);

        $this->actingAs($customer, 'web')
            ->get('/cart')
            ->assertInertia(fn (Assert $page) => $page
                ->where('cart.items.0.status', 'out_of_stock')
                ->where('cart.checkout_ready', false));
    });
});
