<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;

describe('checkout page (FR-10)', function () {
    it('sends a guest to login and back to checkout with the cart merged (AC-15)', function () {
        $customer = Customer::factory()->create(['email' => 'siti@example.test', 'password' => 'rahasia-123']);
        $variant = sellableVariant();
        $token = $this->withCredentials()->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 2])
            ->getCookie('cart_token')?->getValue();

        $this->withCookie('cart_token', (string) $token)->get('/checkout')->assertRedirect('/login');

        $this->withCookie('cart_token', (string) $token)
            ->post('/login', ['email' => 'siti@example.test', 'password' => 'rahasia-123'])
            ->assertRedirect('/checkout');

        $this->get('/checkout')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Checkout/Show')
            ->where('cart.items.0.variant_id', $variant->id)
            ->where('cart.items.0.qty', 2));
        expect(auth('web')->id())->toBe($customer->id);
    });

    it('asks an unverified buyer to verify the email first', function () {
        $customer = Customer::factory()->unverified()->create();
        addToCart($customer, sellableVariant(), 1);

        $this->actingAs($customer, 'web')->get('/checkout')->assertRedirect('/email/verify');
    });

    it('lists the buyer\'s addresses, main address first, with the district', function () {
        [$customer, $first] = buyerWithAddress(district: 'Kebayoran Baru');
        $main = CustomerAddress::factory()->for($customer)
            ->in(ShippingLocation::factory()->create(['district' => 'Cicendo', 'city' => 'Kota Bandung', 'province' => 'Jawa Barat'])->id)
            ->create(['label' => 'Kantor', 'is_default' => true]);
        CustomerAddress::factory()->in($main->shipping_location_id)->create(['label' => 'Alamat orang lain']);
        addToCart($customer, sellableVariant(price: 150_000), 2);

        $this->actingAs($customer, 'web')->get('/checkout')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('addresses', 2)
            ->where('addresses.0.id', $main->id)
            ->where('addresses.0.label', 'Kantor')
            ->where('addresses.0.is_default', true)
            ->where('addresses.0.location', 'Cicendo, Kota Bandung, Jawa Barat')
            ->where('addresses.1.id', $first->id)
            ->where('addresses.1.recipient_name', 'Siti Aminah')
            ->where('cart.subtotal', 300_000)
            ->where('cart.checkout_ready', true));
    });

    it('sends the buyer back to the cart when it is empty or needs fixing', function (Closure $prepare) {
        $customer = Customer::factory()->create();
        $prepare($customer);

        $this->actingAs($customer, 'web')->get('/checkout')->assertRedirect('/cart');
    })->with([
        'empty cart' => [fn (Customer $c) => null],
        'sold-out line' => [function (Customer $c) {
            $variant = sellableVariant(available: 2);
            addToCart($c, $variant, 1);
            InventoryStock::where('variant_id', $variant->id)->update(['reserved' => 2]);
        }],
    ]);
});
