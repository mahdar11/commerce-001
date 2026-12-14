<?php

declare(strict_types=1);

use Database\Seeders\DemoStoreSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Cms\Infrastructure\Models\Banner;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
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

it('gives every product one real photo from the repo, shown for every colour', function () {
    $this->seed(DemoStoreSeeder::class);

    $disk = Storage::disk((string) config('catalog.images.disk'));
    foreach (Product::all() as $product) {
        $images = ProductImage::where('product_id', $product->id)->get();
        expect($images)->toHaveCount(1)
            // Foto stok tidak menampilkan semua warna, jadi tidak diikat ke varian warna tertentu.
            ->and($images->first()->variant_id)->toBeNull()
            ->and($images->first()->alt)->toBe($product->name)
            ->and($disk->exists($images->first()->path))->toBeTrue()
            ->and(is_file(database_path("seeders/demo-photos/{$product->code}.jpg")))->toBeTrue();
    }
});

it('puts three home banners up, each showing and linking to its own products', function () {
    $this->seed(DemoStoreSeeder::class);
    $this->seed(DemoStoreSeeder::class);

    $banners = Banner::query()->orderBy('sort_order')->get();
    expect($banners->pluck('link_url')->all())->toBe(['/c/wanita', '/c/pria', '/c/busana-muslim'])
        ->and($banners->every(fn (Banner $b) => $b->is_active && $b->starts_at === null && $b->ends_at === null))->toBeTrue();

    $disk = Storage::disk((string) config('catalog.images.disk'));
    foreach ($banners as $banner) {
        expect($disk->exists($banner->image_path))->toBeTrue()
            ->and(str_ends_with($banner->image_path, '.webp'))->toBeTrue()
            ->and(Category::where('slug', substr((string) $banner->link_url, 3))->value('is_active'))->toBeTrue();
    }
    expect($disk->allFiles('banners'))->toHaveCount(3);

    $this->get('/')->assertInertia(fn ($page) => $page->has('banners', 3)->where('banners.0.link_url', '/c/wanita'));
});

it('leaves banners alone once an admin has made their own', function () {
    $own = Banner::factory()->create(['title' => 'Promo admin']);

    $this->seed(DemoStoreSeeder::class);

    expect(Banner::query()->pluck('id')->all())->toBe([$own->id]);
});

it('replaces the old plain placeholder photos of demo products, but leaves photos an admin changed', function () {
    $this->seed(DemoStoreSeeder::class);
    $disk = Storage::disk((string) config('catalog.images.disk'));

    // Kondisi database dari seeder versi lama: satu foto polos per warna, terikat ke varian.
    $gamis = Product::where('code', 'GMS-0001')->sole();
    ProductImage::where('product_id', $gamis->id)->delete();
    $placeholders = ProductVariant::where('product_id', $gamis->id)->orderBy('id')->limit(2)->pluck('id')
        ->map(function (int $variantId, int $index) use ($gamis, $disk) {
            $path = "products/{$gamis->id}/lama-{$index}.webp";
            $disk->put($path, 'foto polos');

            return ProductImage::create(['product_id' => $gamis->id, 'variant_id' => $variantId, 'path' => $path, 'alt' => "{$gamis->name} warna Hitam", 'sort_order' => $index + 1]);
        });

    // Foto yang dipasang admin sendiri, juga terikat ke varian: tidak boleh disentuh.
    $kemeja = Product::where('code', 'KMJ-0002')->sole();
    ProductImage::where('product_id', $kemeja->id)->delete();
    $own = ProductImage::create([
        'product_id' => $kemeja->id, 'variant_id' => ProductVariant::where('product_id', $kemeja->id)->value('id'),
        'path' => "products/{$kemeja->id}/milik-admin.webp", 'alt' => 'Foto studio kemeja putih', 'sort_order' => 1,
    ]);

    $this->artisan('db:seed', ['--class' => DemoStoreSeeder::class])
        ->expectsOutputToContain('Foto polos lama diganti foto asli: 1 produk.')
        ->assertSuccessful();

    $images = ProductImage::where('product_id', $gamis->id)->get();
    expect($images)->toHaveCount(1)
        ->and($images->first()->variant_id)->toBeNull()
        ->and($placeholders->every(fn (ProductImage $old) => ! $disk->exists($old->path)))->toBeTrue()
        ->and(ProductImage::where('product_id', $kemeja->id)->pluck('id')->all())->toBe([$own->id]);
});

it('shows the seeded store on the home page and in search', function () {
    $this->seed(DemoStoreSeeder::class);

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->has('new_arrivals', 8));
    $this->get('/search?q=gamis')->assertOk()->assertInertia(fn ($page) => $page->where('products.total', fn (int $total) => $total > 0));
});

it('gives the buyer a few completed past orders, so the best sellers shelf is filled', function () {
    $this->seed(DemoStoreSeeder::class);
    $buyer = Customer::where('email', 'pembeli@example.test')->firstOrFail();

    $orders = Order::query()->orderBy('created_at')->get();
    expect($orders)->not->toBeEmpty()
        ->and($orders->every(fn (Order $o) => $o->customer_id === $buyer->id && $o->status->value === 'completed'
            && $o->paid_at !== null && $o->delivered_at !== null && $o->completed_at !== null
            && $o->created_at->greaterThan(now()->subDays(60))))->toBeTrue();

    // Riwayat status lengkap seperti pesanan yang berjalan normal.
    expect(OrderStatusHistory::where('order_id', $orders->first()->id)->orderBy('id')->pluck('to_status')->all())
        ->toBe(['pending_payment', 'paid', 'processing', 'shipped', 'delivered', 'completed']);

    // Snapshot baris sama dengan katalog: SKU, harga, dan label varian "Warna / Ukuran".
    $item = OrderItem::query()->firstOrFail();
    $variant = ProductVariant::findOrFail($item->variant_id);
    expect($item->sku)->toBe($variant->sku)
        ->and($item->unit_price)->toBe($variant->price)
        ->and($item->variant_label)->toContain(' / ');

    $top = Product::where('code', 'GMS-0001')->value('slug');
    $this->get('/')->assertInertia(fn ($page) => $page->has('best_sellers', 6)->where('best_sellers.0.slug', $top));

    $this->actingAs($buyer, 'web')
        ->get("/account/orders/{$orders->first()->ulid}/invoice")
        ->assertOk();
});

it('can run again without duplicating anything, and gives the buyer a fresh password each time', function () {
    $this->seed(DemoStoreSeeder::class);
    $firstHash = Customer::where('email', 'pembeli@example.test')->value('password');
    $counts = [Category::count(), Product::count(), ProductVariant::count(), ProductImage::count(), StockMovement::count(), CustomerAddress::count(), Order::count()];

    $this->seed(DemoStoreSeeder::class);

    expect([Category::count(), Product::count(), ProductVariant::count(), ProductImage::count(), StockMovement::count(), CustomerAddress::count(), Order::count()])->toBe($counts)
        ->and(Customer::where('email', 'pembeli@example.test')->value('password'))->not->toBe($firstHash)
        ->and(Hash::check('password', (string) Customer::where('email', 'pembeli@example.test')->value('password')))->toBeFalse();
});

it('refuses to run outside local development', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => (new DemoStoreSeeder)->run())->toThrow(RuntimeException::class, 'APP_ENV=local');
    expect(Product::count())->toBe(0);
});
