<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;

/** Pembeli terverifikasi dengan satu alamat di kecamatan berkode JNE CGK10101. */
function buyerWithAddress(?Customer $customer = null, ?string $district = null): array
{
    $customer ??= Customer::factory()->create();
    $location = ShippingLocation::factory()->create([
        'province' => 'DKI Jakarta', 'city' => 'Kota Jakarta Selatan', 'jne_destination_code' => 'CGK10101',
        ...($district === null ? [] : ['district' => $district]),
    ]);
    $address = CustomerAddress::factory()->for($customer)->in($location->id)->create([
        'recipient_name' => 'Siti Aminah', 'phone' => '081234567890', 'address_line' => 'Jl. Melawai No. 5', 'postal_code' => '12110',
    ]);

    return [$customer, $address];
}

function addToCart(Customer $customer, ProductVariant $variant, int $qty): void
{
    test()->actingAs($customer, 'web')
        ->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => $qty])
        ->assertSuccessful();
}

function checkout(Customer $customer, array $body, ?string $key = 'kunci-checkout-0001'): TestResponse
{
    $headers = $key === null ? [] : ['Idempotency-Key' => $key];

    return test()->actingAs($customer, 'web')->postJson('/api/v1/checkout', $body, $headers);
}
