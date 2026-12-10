<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;

beforeEach(function () {
    Sleep::fake();
    config([
        'shipping.driver' => 'jne',
        'shipping.packing_weight_g' => 100,
        'services.jne' => [
            'base_url' => 'https://jne.test',
            'username' => 'TOKOFASHION',
            'api_key' => 'kunci-rahasia',
            'origin_code' => 'BDO10000',
            'timeout' => 5,
        ],
    ]);
});

/** Alamat pembeli di kecamatan dengan kode tujuan JNE CGK10101. */
function quoteAddress(?Customer $customer = null): CustomerAddress
{
    $location = ShippingLocation::factory()->create(['jne_destination_code' => 'CGK10101']);

    return CustomerAddress::factory()->for($customer ?? Customer::factory())->in($location->id)->create();
}

function fakeJneTariff(): void
{
    Http::fake(['https://jne.test/tracing/api/pricedev' => Http::response(json_decode(
        (string) file_get_contents(base_path('Modules/Shipping/Tests/Fixtures/jne/pricedev.json')),
        true,
    ))]);
}

it('quotes JNE services for the cart weight plus packing to the address district (AC-07)', function () {
    fakeJneTariff();
    $address = quoteAddress();
    $variant = sellableVariant();
    $variant->update(['weight_g' => 600]);
    $this->actingAs($address->customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 2]);

    $this->actingAs($address->customer, 'web')
        ->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id])
        ->assertOk()
        ->assertJsonPath('weight_g', 1300)
        ->assertJsonPath('data', [
            ['service' => 'OKE', 'name' => 'JNE OKE', 'cost' => 18_000, 'etd_from' => 2, 'etd_to' => 3],
            ['service' => 'REG', 'name' => 'JNE Reguler', 'cost' => 22_000, 'etd_from' => 1, 'etd_to' => 2],
            ['service' => 'YES', 'name' => 'JNE YES', 'cost' => 36_000, 'etd_from' => 1, 'etd_to' => 1],
        ]);

    // Respons kedua dalam 12 jam diambil dari cache.
    $this->actingAs($address->customer, 'web')->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id])->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['thru'] === 'CGK10101' && (string) $request['weight'] === '2');
});

it('rounds packing into the next kilogram', function () {
    fakeJneTariff();
    $address = quoteAddress();
    $this->actingAs($address->customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => sellableVariant()->id, 'qty' => 2]);

    $this->actingAs($address->customer, 'web')
        ->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id])
        ->assertJsonPath('weight_g', 1100);

    Http::assertSent(fn (Request $request) => (string) $request['weight'] === '2');
});

it('ignores weight, destination and cost sent by the client (AC-03)', function () {
    fakeJneTariff();
    $address = quoteAddress();
    $this->actingAs($address->customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => sellableVariant()->id, 'qty' => 1]);

    $this->actingAs($address->customer, 'web')
        ->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id, 'weight' => 1, 'thru' => 'XXX', 'cost' => 1])
        ->assertJsonPath('weight_g', 600)
        ->assertJsonPath('data.0.cost', 18_000);

    Http::assertSent(fn (Request $request) => $request['thru'] === 'CGK10101' && (string) $request['weight'] === '1');
});

it('weighs only the lines that can be bought', function () {
    fakeJneTariff();
    $address = quoteAddress();
    [$ok, $soldOut] = [sellableVariant(), sellableVariant()];
    foreach ([$ok, $soldOut] as $variant) {
        $this->actingAs($address->customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 2]);
    }
    InventoryStock::whereKey($soldOut->id)->update(['on_hand' => 0]);

    $this->actingAs($address->customer, 'web')
        ->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id])
        ->assertJsonPath('weight_g', 1100);
});

it('refuses an empty cart without calling JNE', function () {
    Http::fake();
    $address = quoteAddress();

    $this->actingAs($address->customer, 'web')
        ->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cart' => 'Keranjang masih kosong.']);

    Http::assertNothingSent();
});

it('refuses an address that is not the customer\'s own (T-IDOR)', function (Closure $addressId) {
    Http::fake();
    $customer = Customer::factory()->create();
    $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => sellableVariant()->id, 'qty' => 1]);

    $this->actingAs($customer, 'web')
        ->postJson('/api/v1/shipping/quotes', ['address_id' => $addressId()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['address_id' => 'Pilih alamat dari buku alamat Anda.']);

    Http::assertNothingSent();
})->with([
    'someone else\'s' => [fn () => quoteAddress()->id],
    'unknown' => [fn () => 999_999],
    'missing' => [fn () => null],
    'not a number' => [fn () => 'abc'],
]);

it('is for logged-in customers only', function () {
    $this->postJson('/api/v1/shipping/quotes', ['address_id' => 1])->assertUnauthorized();
});

it('tells the customer to try again when JNE is down and nothing is cached (FSD §6)', function () {
    Http::fake(['https://jne.test/*' => Http::response('Bad Gateway', 502)]);
    $address = quoteAddress();
    $this->actingAs($address->customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => sellableVariant()->id, 'qty' => 1]);

    $this->actingAs($address->customer, 'web')
        ->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id])
        ->assertServiceUnavailable()
        ->assertExactJson(['message' => 'Ongkir belum bisa dihitung, coba lagi.']);
});

it('limits quotes to 30 a minute per customer (FSD §10)', function () {
    config(['shipping.driver' => 'flat']);
    $address = quoteAddress();
    $this->actingAs($address->customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => sellableVariant()->id, 'qty' => 1]);

    foreach (range(1, 30) as $_) {
        $this->actingAs($address->customer, 'web')->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id])->assertOk();
    }

    $this->actingAs($address->customer, 'web')
        ->postJson('/api/v1/shipping/quotes', ['address_id' => $address->id])
        ->assertTooManyRequests();
});
