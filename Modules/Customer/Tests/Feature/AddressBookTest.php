<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->customer = Customer::factory()->create();
    $this->location = ShippingLocation::factory()->create(['province' => 'Jawa Barat', 'city' => 'Kota Bandung', 'district' => 'Cicendo']);
});

/** @return array<string, mixed> */
function addressForm(int $locationId, array $overrides = []): array
{
    return [
        'label' => 'Rumah',
        'recipient_name' => 'Siti Aminah',
        'phone' => '0812-3456-7890',
        'address_line' => 'Jl. Pajajaran No. 10, RT 02/RW 03',
        'shipping_location_id' => $locationId,
        'postal_code' => '40171',
        'is_default' => false,
        ...$overrides,
    ];
}

it('asks a guest to log in', function () {
    $this->get('/account/addresses')->assertRedirect('/login');
});

it('lists only the customer\'s own addresses, the default first', function () {
    CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['label' => 'Kantor', 'is_default' => false]);
    CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['label' => 'Rumah', 'is_default' => true, 'shipping_location_id' => $this->location->id]);
    CustomerAddress::factory()->in($this->location->id)->create(['label' => 'Orang lain']);

    $this->actingAs($this->customer, 'web')
        ->get('/account/addresses')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/Account/Addresses/Index')
            ->has('addresses', 2)
            ->where('addresses.0.label', 'Rumah')
            ->where('addresses.0.is_default', true)
            ->where('addresses.0.location', 'Cicendo, Kota Bandung, Jawa Barat'));
});

it('makes the first address the default and keeps a single default', function () {
    $this->actingAs($this->customer, 'web')
        ->post('/account/addresses', addressForm($this->location->id))
        ->assertRedirect('/account/addresses')
        ->assertSessionHas('flash.success', 'Alamat disimpan.');

    $first = CustomerAddress::sole();
    expect($first->is_default)->toBeTrue();

    $this->actingAs($this->customer, 'web')
        ->post('/account/addresses', addressForm($this->location->id, ['label' => 'Kantor', 'is_default' => true]));

    expect($first->fresh()->is_default)->toBeFalse()
        ->and(CustomerAddress::where('label', 'Kantor')->value('is_default'))->toBeTrue();
});

it('stores the phone number in one format and ignores a customer id from the form', function () {
    $other = Customer::factory()->create();

    $this->actingAs($this->customer, 'web')
        ->post('/account/addresses', addressForm($this->location->id, ['phone' => '+62 812 3456 7890', 'customer_id' => $other->id]));

    expect(CustomerAddress::sole())
        ->phone->toBe('081234567890')
        ->customer_id->toBe($this->customer->id);
});

it('validates the address', function (Closure $input, string $field) {
    $this->actingAs($this->customer, 'web')
        ->post('/account/addresses', addressForm($this->location->id, $input()))
        ->assertSessionHasErrors($field);

    expect(CustomerAddress::count())->toBe(0);
})->with([
    'no recipient' => [fn () => ['recipient_name' => ''], 'recipient_name'],
    'phone not Indonesian mobile' => [fn () => ['phone' => '021-123'], 'phone'],
    'unknown district' => [fn () => ['shipping_location_id' => 999_999], 'shipping_location_id'],
    'postal code not 5 digits' => [fn () => ['postal_code' => '4017'], 'postal_code'],
    'address too short' => [fn () => ['address_line' => 'Jl'], 'address_line'],
    'address too long' => [fn () => ['address_line' => str_repeat('a', 256)], 'address_line'],
]);

it('updates an address and switches the default', function () {
    $home = CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['is_default' => true]);
    $office = CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['is_default' => false]);

    $this->actingAs($this->customer, 'web')
        ->get("/account/addresses/{$office->id}/edit")
        ->assertInertia(fn ($page) => $page->component('Customer/Account/Addresses/Edit')->where('address.id', $office->id));

    $this->actingAs($this->customer, 'web')
        ->put("/account/addresses/{$office->id}", addressForm($this->location->id, ['recipient_name' => 'Budi', 'is_default' => true]))
        ->assertRedirect('/account/addresses');

    expect($office->fresh())->recipient_name->toBe('Budi')->is_default->toBeTrue()
        ->and($home->fresh()->is_default)->toBeFalse();

    $this->actingAs($this->customer, 'web')->post("/account/addresses/{$home->id}/default")->assertRedirect('/account/addresses');
    expect($home->fresh()->is_default)->toBeTrue()
        ->and($office->fresh()->is_default)->toBeFalse();
});

it('keeps the default when the default address is edited without the flag', function () {
    $home = CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['is_default' => true]);

    $this->actingAs($this->customer, 'web')
        ->put("/account/addresses/{$home->id}", addressForm($this->location->id, ['is_default' => false]));

    expect($home->fresh()->is_default)->toBeTrue();
});

it('promotes another address when the default one is deleted', function () {
    $home = CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['is_default' => true]);
    $office = CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['is_default' => false]);

    $this->actingAs($this->customer, 'web')
        ->delete("/account/addresses/{$home->id}")
        ->assertRedirect('/account/addresses')
        ->assertSessionHas('flash.success', 'Alamat dihapus.');

    expect(CustomerAddress::find($home->id))->toBeNull()
        ->and($office->fresh()->is_default)->toBeTrue();
});

it('returns 404 for someone else\'s address', function () {
    $foreign = CustomerAddress::factory()->in($this->location->id)->create(['recipient_name' => 'Asli']);
    $this->actingAs($this->customer, 'web');

    $this->get("/account/addresses/{$foreign->id}/edit")->assertNotFound();
    $this->put("/account/addresses/{$foreign->id}", addressForm($this->location->id, ['recipient_name' => 'Diubah']))->assertNotFound();
    $this->post("/account/addresses/{$foreign->id}/default")->assertNotFound();
    $this->delete("/account/addresses/{$foreign->id}")->assertNotFound();

    expect($foreign->fresh()->recipient_name)->toBe('Asli');
});

it('keeps at most 20 addresses per customer', function () {
    CustomerAddress::factory()->in($this->location->id)->for($this->customer)->count(20)->sequence(fn ($s) => ['is_default' => $s->index === 0])->create();

    $this->actingAs($this->customer, 'web')
        ->post('/account/addresses', addressForm($this->location->id))
        ->assertSessionHasErrors(['address' => 'Maksimal 20 alamat. Hapus alamat yang tidak dipakai dulu.']);

    expect(CustomerAddress::count())->toBe(20);
});

it('lets the database keep one default address per customer', function () {
    CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['is_default' => true]);

    expect(fn () => DB::transaction(fn () => CustomerAddress::factory()->in($this->location->id)->for($this->customer)->create(['is_default' => true])))
        ->toThrow(QueryException::class, 'customer_addresses_one_default');
});

it('has a Svelte file for every address page', function () {
    $base = dirname(__DIR__, 2).'/resources/js/pages';

    foreach (['Account/Addresses/Index', 'Account/Addresses/Create', 'Account/Addresses/Edit'] as $page) {
        expect(file_exists("{$base}/{$page}.svelte"))->toBeTrue("Halaman {$page} belum ada.");
    }
});
