<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;

describe('cart count in the store header (FR-09)', function () {
    it('counts every piece in the cart of a signed-in buyer, not only the lines', function () {
        $customer = Customer::factory()->create();
        addToCart($customer, sellableVariant(), 2);
        addToCart($customer, sellableVariant(), 3);
        addToCart(Customer::factory()->create(), sellableVariant(), 4);

        $this->actingAs($customer, 'web')->get('/cart')
            ->assertInertia(fn (Assert $page) => $page->where('store.cart_count', 5));
    });

    it('counts the guest cart remembered in the cart_token cookie', function () {
        $token = $this->withCredentials()->postJson('/api/v1/cart/items', ['variant_id' => sellableVariant()->id, 'qty' => 2])
            ->getCookie('cart_token')?->getValue();

        $this->withCookie('cart_token', (string) $token)->get('/login')
            ->assertInertia(fn (Assert $page) => $page->where('store.cart_count', 2));
    });

    it('is zero for a new visitor, without creating a cart', function () {
        $this->get('/login')
            ->assertCookieMissing('cart_token')
            ->assertInertia(fn (Assert $page) => $page->where('store.cart_count', 0));

        $this->assertDatabaseCount('carts', 0);
    });
});
