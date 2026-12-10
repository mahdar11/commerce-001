<?php

declare(strict_types=1);

use Database\Seeders\DemoStoreSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;

beforeEach(function () {
    Storage::fake((string) config('catalog.images.disk'));
    ShippingLocation::query()->create([
        'province' => 'Jawa Barat', 'city' => 'Kota Bandung', 'district' => 'Coblong',
        'postal_code' => '40132', 'jne_destination_code' => 'BDO10003',
    ]);
});

it('fills a local store with categories, active products in stock with photos, and a buyer who can check out', function () {
    $this->artisan('db:seed', ['--class' => DemoStoreSeeder::class])
        ->expectsOutputToContain('pembeli@example.test')
        ->assertSuccessful();

    expect(Category::count())->toBeGreaterThanOrEqual(8)
        ->and(Category::whereNotNull('parent_id')->count())->toBeGreaterThan(0)
        ->and(Product::where('status', 'active')->count())->toBe(12)
        ->and(Product::whereNull('published_at')->count())->toBe(0)
        ->and(ProductImage::count())->toBeGreaterThanOrEqual(12)
        ->and(InventoryStock::where('on_hand', '>', 0)->count())->toBeGreaterThan(ProductVariant::count() / 2)
        ->and(InventoryStock::where('on_hand', 0)->count())->toBeGreaterThan(0)
        ->and(StockMovement::where('type', 'in')->count())->toBe(InventoryStock::where('on_hand', '>', 0)->count())
        ->and(ProductVariant::whereNotNull('compare_at_price')->count())->toBeGreaterThan(0);

    $buyer = Customer::where('email', 'pembeli@example.test')->sole();
    expect($buyer->email_verified_at)->not->toBeNull()
        ->and(CustomerAddress::where('customer_id', $buyer->id)->where('is_default', true)->count())->toBe(1);
});

it('shows the seeded store on the home page and in search', function () {
    $this->seed(DemoStoreSeeder::class);

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->has('new_arrivals', 8));
    $this->get('/search?q=gamis')->assertOk()->assertInertia(fn ($page) => $page->where('products.total', fn (int $total) => $total > 0));
});

it('can run again without duplicating anything, and gives the buyer a fresh password each time', function () {
    $this->seed(DemoStoreSeeder::class);
    $firstHash = Customer::where('email', 'pembeli@example.test')->value('password');
    $counts = [Category::count(), Product::count(), ProductVariant::count(), ProductImage::count(), StockMovement::count(), CustomerAddress::count()];

    $this->seed(DemoStoreSeeder::class);

    expect([Category::count(), Product::count(), ProductVariant::count(), ProductImage::count(), StockMovement::count(), CustomerAddress::count()])->toBe($counts)
        ->and(Customer::where('email', 'pembeli@example.test')->value('password'))->not->toBe($firstHash)
        ->and(Hash::check('password', (string) Customer::where('email', 'pembeli@example.test')->value('password')))->toBeFalse();
});

it('refuses to run outside local development', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => (new DemoStoreSeeder)->run())->toThrow(RuntimeException::class, 'APP_ENV=local');
    expect(Product::count())->toBe(0);
});
