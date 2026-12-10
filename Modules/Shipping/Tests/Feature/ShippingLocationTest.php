<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Shipping\Domain\Contracts\LocationSnapshot;
use Modules\Shipping\Domain\Contracts\ShippingLocations;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

function locationCsv(string $body): string
{
    $path = tempnam(sys_get_temp_dir(), 'loc').'.csv';
    file_put_contents($path, "province,city,district,postal_code,jne_destination_code\n".$body);

    return $path;
}

describe('import', function () {
    it('imports districts with their JNE destination code from a CSV (FSD §6)', function () {
        $file = locationCsv(implode("\n", [
            'Jawa Barat,Kota Bandung,Cicendo,40171,bdo10013',
            'Jawa Barat,Kota Bandung,Coblong,40132,BDO10008',
            'DKI Jakarta,Jakarta Selatan,Kebayoran Baru,12110,CGK10101',
            'Jawa Barat,Kota Bandung,,40111,BDO10000',
            'Jawa Barat,Kota Bandung,Sukajadi,4016,BDO10020',
            'Jawa Barat,Kota Bandung,Andir,40181,BDO 100',
        ]));

        $this->artisan('shipping:import-locations', ['file' => $file])
            ->expectsOutputToContain('Baris 5 dilewati')
            ->expectsOutputToContain('Baris 6 dilewati')
            ->expectsOutputToContain('Baris 7 dilewati')
            ->expectsOutputToContain('3 lokasi diimpor, 3 baris dilewati.')
            ->assertSuccessful();

        expect(ShippingLocation::count())->toBe(3)
            ->and(ShippingLocation::where('district', 'Cicendo')->value('jne_destination_code'))->toBe('BDO10013');
    });

    it('updates a district on re-import instead of duplicating it', function () {
        $this->artisan('shipping:import-locations', ['file' => locationCsv('Jawa Barat,Kota Bandung,Cicendo,40171,BDO10013')]);
        $this->artisan('shipping:import-locations', ['file' => locationCsv('Jawa Barat,Kota Bandung,Cicendo,40172,BDO10099')])
            ->assertSuccessful();

        expect(ShippingLocation::sole())
            ->jne_destination_code->toBe('BDO10099')
            ->postal_code->toBe('40172');
    });

    it('fails on a missing file or a wrong header', function () {
        $this->artisan('shipping:import-locations', ['file' => '/tidak/ada.csv'])->assertFailed();

        $wrong = tempnam(sys_get_temp_dir(), 'loc');
        file_put_contents($wrong, "kota,kecamatan\nBandung,Cicendo\n");
        $this->artisan('shipping:import-locations', ['file' => $wrong])
            ->expectsOutputToContain('Header harus: province,city,district,postal_code,jne_destination_code')
            ->assertFailed();

        expect(ShippingLocation::count())->toBe(0);
    });

    it('ships a development sample whose codes cannot be mistaken for real JNE codes', function () {
        $this->artisan('shipping:import-locations', ['file' => dirname(__DIR__, 2).'/Database/data/dev-locations.csv'])
            ->expectsOutputToContain('15 lokasi diimpor, 0 baris dilewati.')
            ->assertSuccessful();

        expect(ShippingLocation::pluck('jne_destination_code')->every(fn (string $code) => str_starts_with($code, 'DEV')))->toBeTrue();
    });
});

describe('search', function () {
    beforeEach(function () {
        ShippingLocation::factory()->create(['province' => 'Jawa Barat', 'city' => 'Kota Bandung', 'district' => 'Cicendo', 'postal_code' => '40171']);
        ShippingLocation::factory()->create(['province' => 'Jawa Barat', 'city' => 'Kota Bandung', 'district' => 'Coblong']);
        ShippingLocation::factory()->create(['province' => 'Jawa Barat', 'city' => 'Kota Cimahi', 'district' => 'Cimahi Tengah']);
    });

    it('finds districts by any part of district, city or province for a logged-in customer', function () {
        $this->actingAs(Customer::factory()->create(), 'web')
            ->getJson('/api/v1/locations?q=cicendo bandung')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.label', 'Cicendo, Kota Bandung, Jawa Barat')
            ->assertJsonPath('data.0.postal_code', '40171')
            ->assertJsonMissingPath('data.0.jne_destination_code');

        $this->actingAs(Customer::factory()->create(), 'web')
            ->getJson('/api/v1/locations?q=BANDUNG')
            ->assertJsonCount(2, 'data');
    });

    it('returns at most 20 results', function () {
        ShippingLocation::factory()->count(25)->create(['city' => 'Kabupaten Garut']);

        $this->actingAs(Customer::factory()->create(), 'web')
            ->getJson('/api/v1/locations?q=garut')
            ->assertJsonCount(20, 'data');
    });

    it('asks for at least 3 characters and a login', function () {
        $this->actingAs(Customer::factory()->create(), 'web')
            ->getJson('/api/v1/locations?q=ci')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        auth('web')->logout();
        $this->getJson('/api/v1/locations?q=cicendo')->assertUnauthorized();
    });

    it('treats LIKE wildcards in the query as plain text', function () {
        $this->actingAs(Customer::factory()->create(), 'web')
            ->getJson('/api/v1/locations?q=%%%')
            ->assertJsonCount(0, 'data');
    });
});

it('gives other modules a snapshot of a location', function () {
    $location = ShippingLocation::factory()->create([
        'province' => 'Jawa Barat', 'city' => 'Kota Bandung', 'district' => 'Cicendo', 'postal_code' => '40171', 'jne_destination_code' => 'BDO10013',
    ]);

    $snapshot = app(ShippingLocations::class)->find($location->id);

    expect($snapshot)->toBeInstanceOf(LocationSnapshot::class)
        ->and($snapshot->label())->toBe('Cicendo, Kota Bandung, Jawa Barat')
        ->and($snapshot->jneDestinationCode)->toBe('BDO10013')
        ->and(app(ShippingLocations::class)->find(999_999))->toBeNull()
        ->and(app(ShippingLocations::class)->labels([$location->id, 999_999]))->toBe([$location->id => 'Cicendo, Kota Bandung, Jawa Barat']);
});

it('lets the database keep one row per district', function () {
    ShippingLocation::factory()->create(['province' => 'Jawa Barat', 'city' => 'Kota Bandung', 'district' => 'Cicendo']);

    expect(fn () => DB::transaction(fn () => ShippingLocation::factory()->create(['province' => 'Jawa Barat', 'city' => 'Kota Bandung', 'district' => 'Cicendo'])))
        ->toThrow(QueryException::class, 'shipping_locations_district_unique');
});
