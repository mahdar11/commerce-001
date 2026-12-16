<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Application\Data\CategoryData;
use Modules\Catalog\Database\Seeders\CatalogAttributeSeeder;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Services\CategoryEditor;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Order\Domain\Contracts\SalesRanking;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 03:00:00');
    $this->seed(CatalogAttributeSeeder::class);
    fakeSales([]);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * Produk aktif untuk etalase. Varian: [warna, ukuran, harga retail, stok, atribut tambahan].
 *
 * @param  list<array{0: string, 1: string, 2: int, 3: int, 4?: array<string, mixed>}>  $variants
 * @param  array<string, mixed>  $attributes
 */
function shelfProduct(string $name, ?Category $category = null, array $variants = [['HTM', 'M', 150_000, 5]], array $attributes = []): Product
{
    static $sequence = 0;
    $code = sprintf('PRD-%04d', ++$sequence);

    $product = Product::factory()->create([
        'name' => $name,
        'slug' => str($name)->slug()->toString(),
        'code' => $code,
        'status' => 'active',
        'category_id' => $category?->id,
        ...array_diff_key($attributes, ['published_at' => true]),
    ]);
    $product->forceFill(['published_at' => $attributes['published_at'] ?? now()])->save();

    foreach ($variants as $row) {
        [$color, $size, $price, $stock] = $row;
        $extra = $row[4] ?? [];
        $variant = ProductVariant::factory()->for($product)->create([
            'sku' => "{$code}-{$color}-{$size}", 'price' => $price, 'weight_g' => 400, 'status' => 'active', ...$extra,
        ]);
        foreach ([$color, $size] as $value) {
            $row = AttributeValue::query()->where('value', $value)->sole();
            $variant->attributeValues()->attach($row->id, ['attribute_id' => $row->attribute_id]);
        }
        InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => $stock, 'reserved' => 0]);
    }

    return $product;
}

/** @param array<int, int> $unitsByVariant */
function fakeSales(array $unitsByVariant): void
{
    app()->instance(SalesRanking::class, new class($unitsByVariant) implements SalesRanking
    {
        /** @param array<int, int> $units */
        public function __construct(private array $units) {}

        public function unitsSoldByVariant(DateTimeInterface $since): array
        {
            return $this->units;
        }
    });
}

function firstVariantOf(Product $product): ProductVariant
{
    return ProductVariant::query()->where('product_id', $product->id)->orderBy('id')->firstOrFail();
}

/** @return list<string> slug produk di halaman, berurutan */
function shelfSlugs(TestResponse $response, string $prop = 'products.data'): array
{
    return array_column($response->inertiaProps($prop), 'slug');
}

describe('home page', function () {
    it('shows top-level categories, newest arrivals and best sellers', function () {
        $women = Category::factory()->create(['name' => 'Wanita', 'slug' => 'wanita', 'sort_order' => 2]);
        Category::factory()->create(['name' => 'Pria', 'slug' => 'pria', 'sort_order' => 1]);
        Category::factory()->create(['name' => 'Arsip', 'slug' => 'arsip', 'is_active' => false]);
        Category::factory()->create(['name' => 'Gamis', 'slug' => 'gamis', 'parent_id' => $women->id]);

        $old = shelfProduct('Kemeja Lama', $women, attributes: ['published_at' => now()->subDays(5)]);
        $new = shelfProduct('Gamis Baru', $women, attributes: ['published_at' => now()->subDay()]);
        shelfProduct('Draft Rahasia', $women, attributes: ['status' => 'draft']);
        fakeSales([firstVariantOf($old)->id => 7]);

        $response = $this->get('/')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Home')
                ->where('categories', [
                    ['name' => 'Pria', 'slug' => 'pria', 'image_url' => null],
                    ['name' => 'Wanita', 'slug' => 'wanita', 'image_url' => null],
                ])
                ->where('price_group', 'retail'));

        expect(shelfSlugs($response, 'new_arrivals'))->toBe(['gamis-baru', 'kemeja-lama'])
            ->and(shelfSlugs($response, 'best_sellers'))->toBe(['kemeja-lama']);
    });

    it('illustrates each category with the first photo of its newest product on sale, subcategories included', function () {
        $women = Category::factory()->create(['name' => 'Wanita', 'slug' => 'wanita', 'sort_order' => 1]);
        $gamis = Category::factory()->create(['name' => 'Gamis', 'slug' => 'gamis', 'parent_id' => $women->id]);
        $hidden = Category::factory()->create(['name' => 'Lama', 'slug' => 'lama', 'parent_id' => $women->id, 'is_active' => false]);
        Category::factory()->create(['name' => 'Pria', 'slug' => 'pria', 'sort_order' => 2]);

        $photo = fn (Product $product, string $path, int $order = 1) => ProductImage::factory()->for($product)->create(['path' => $path, 'sort_order' => $order]);
        $photo(shelfProduct('Blus Lama', $women, attributes: ['published_at' => now()->subDays(9)]), 'products/blus.webp');
        $newest = shelfProduct('Gamis Baru', $gamis, attributes: ['published_at' => now()->subDays(3)]);
        $photo($newest, 'products/gamis-belakang.webp', 2);
        $photo($newest, 'products/gamis-depan.webp', 1);
        // Lebih baru, tetapi tidak boleh dipakai: tanpa foto, draft, tanpa varian aktif, atau subkategori nonaktif.
        shelfProduct('Tanpa Foto', $women);
        $photo(shelfProduct('Draft Rahasia', $women, attributes: ['status' => 'draft']), 'products/draft.webp');
        $photo(shelfProduct('Varian Mati', $women, [['HTM', 'M', 150_000, 5, ['status' => 'inactive']]]), 'products/mati.webp');
        $photo(shelfProduct('Koleksi Lama', $hidden), 'products/tersembunyi.webp');

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('categories.0.image_url', fn (string $url) => str_ends_with($url, '/products/gamis-depan.webp'))
            ->where('categories.1.image_url', null));
    });

    it('no longer sends shoppers to the admin login', function () {
        $this->get('/')->assertOk();
    });
});

describe('category page', function () {
    it('lists active products from the category and its active subcategories only', function () {
        $women = Category::factory()->create(['name' => 'Wanita', 'slug' => 'wanita']);
        $gamis = Category::factory()->create(['name' => 'Gamis', 'slug' => 'gamis', 'parent_id' => $women->id, 'sort_order' => 1]);
        $hidden = Category::factory()->create(['name' => 'Lama', 'slug' => 'lama', 'parent_id' => $women->id, 'is_active' => false]);
        $men = Category::factory()->create(['name' => 'Pria', 'slug' => 'pria']);

        shelfProduct('Blus Linen', $women);
        shelfProduct('Gamis Katun', $gamis);
        shelfProduct('Gamis Tersembunyi', $hidden);
        shelfProduct('Kemeja Pria', $men);
        shelfProduct('Blus Draft', $women, attributes: ['status' => 'draft']);
        shelfProduct('Blus Arsip', $women, attributes: ['status' => 'archived']);
        shelfProduct('Blus Tanpa Varian Aktif', $women, [['HTM', 'M', 150_000, 5, ['status' => 'inactive']]]);

        $response = $this->get('/c/wanita')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Category/Show')
                ->where('category', ['name' => 'Wanita', 'slug' => 'wanita'])
                ->where('breadcrumbs', [])
                ->where('subcategories', [['name' => 'Gamis', 'slug' => 'gamis']])
                ->where('products.total', 2));

        expect(shelfSlugs($response))->toEqualCanonicalizing(['blus-linen', 'gamis-katun']);

        $this->get('/c/gamis')->assertInertia(fn (Assert $page) => $page
            ->where('breadcrumbs', [['name' => 'Wanita', 'slug' => 'wanita']])
            ->where('products.total', 1));
    });

    it('answers 404 for an unknown or inactive category', function () {
        Category::factory()->create(['slug' => 'arsip', 'is_active' => false]);

        $this->get('/c/arsip')->assertNotFound();
        $this->get('/c/tidak-ada')->assertNotFound();
    });

    it('shows the "from" price, strike-through price, photo, colours and stock on each card', function () {
        Storage::fake((string) config('catalog.images.disk'));
        $category = Category::factory()->create(['slug' => 'gamis']);
        $product = shelfProduct('Gamis Katun', $category, [
            ['NVY', 'S', 150_000, 0, ['compare_at_price' => 180_000]],
            ['HTM', 'M', 165_000, 0],
        ]);
        ProductImage::factory()->for($product)->create(['path' => 'products/gamis-1.jpg', 'alt' => 'Gamis katun navy', 'sort_order' => 1]);
        ProductImage::factory()->for($product)->create(['path' => 'products/gamis-0.jpg', 'alt' => 'Gamis katun tampak depan', 'sort_order' => 0]);

        $card = $this->get('/c/gamis')->inertiaProps('products.data.0');

        expect($card)->toMatchArray([
            'slug' => 'gamis-katun',
            'name' => 'Gamis Katun',
            'price' => 150_000,
            'price_varies' => true,
            'compare_at_price' => 180_000,
            'in_stock' => false,
            'colors' => [['label' => 'Hitam', 'hex_color' => '#000000'], ['label' => 'Navy', 'hex_color' => '#1F2A44']],
        ])->and($card['image']['alt'])->toBe('Gamis katun tampak depan')
            ->and($card['image']['url'])->toEndWith('products/gamis-0.jpg');
    });

    it('prices cards for the signed-in reseller through the PriceResolver, never for guests', function () {
        $category = Category::factory()->create(['slug' => 'gamis']);
        $product = shelfProduct('Gamis Katun', $category);
        resellerTiers(firstVariantOf($product), [1 => 120_000, 12 => 110_000]);

        $this->get('/c/gamis')->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.price', 150_000)->where('price_group', 'retail'));

        $this->actingAs(Customer::factory()->reseller()->create(), 'web')->get('/c/gamis')->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.price', 120_000)->where('price_group', 'reseller'));
    });

    it('matches size and colour on the same variant, so Black-S plus Navy-M is not "Black in M"', function () {
        $category = Category::factory()->create(['slug' => 'gamis']);
        shelfProduct('Gamis Campur', $category, [['HTM', 'S', 150_000, 5], ['NVY', 'M', 150_000, 5]]);
        shelfProduct('Gamis Hitam M', $category, [['HTM', 'M', 150_000, 5]]);

        $response = $this->get('/c/gamis?color=HTM&size=M');

        expect(shelfSlugs($response))->toBe(['gamis-hitam-m'])
            ->and($response->inertiaProps('filters'))->toMatchArray(['color' => ['HTM'], 'size' => ['M']]);
    });

    it('filters by retail price range and by stock that can still be bought', function () {
        $category = Category::factory()->create(['slug' => 'gamis']);
        shelfProduct('Gamis Murah', $category, [['HTM', 'M', 90_000, 5]]);
        shelfProduct('Gamis Sedang', $category, [['HTM', 'M', 150_000, 5]]);
        shelfProduct('Gamis Habis', $category, [['HTM', 'M', 160_000, 0]]);
        $reserved = shelfProduct('Gamis Dipesan', $category, [['HTM', 'M', 170_000, 2]]);
        InventoryStock::where('variant_id', firstVariantOf($reserved)->id)->update(['reserved' => 2]);

        expect(shelfSlugs($this->get('/c/gamis?min_price=100000&max_price=200000&sort=price_asc')))
            ->toBe(['gamis-sedang', 'gamis-habis', 'gamis-dipesan'])
            ->and(shelfSlugs($this->get('/c/gamis?in_stock=1')))->toEqualCanonicalizing(['gamis-murah', 'gamis-sedang']);
    });

    it('sorts by newest, price and best sellers', function () {
        $category = Category::factory()->create(['slug' => 'gamis']);
        $a = shelfProduct('Gamis A', $category, [['HTM', 'M', 200_000, 5]], ['published_at' => now()->subDays(3)]);
        shelfProduct('Gamis B', $category, [['HTM', 'M', 100_000, 5], ['HTM', 'L', 300_000, 5]], ['published_at' => now()->subDays(1)]);
        $c = shelfProduct('Gamis C', $category, [['HTM', 'M', 150_000, 5]], ['published_at' => now()->subDays(2)]);
        fakeSales([firstVariantOf($c)->id => 9, firstVariantOf($a)->id => 4]);

        expect(shelfSlugs($this->get('/c/gamis')))->toBe(['gamis-b', 'gamis-c', 'gamis-a'])
            ->and(shelfSlugs($this->get('/c/gamis?sort=price_asc')))->toBe(['gamis-b', 'gamis-c', 'gamis-a'])
            ->and(shelfSlugs($this->get('/c/gamis?sort=price_desc')))->toBe(['gamis-a', 'gamis-c', 'gamis-b'])
            ->and(shelfSlugs($this->get('/c/gamis?sort=bestselling')))->toBe(['gamis-c', 'gamis-a', 'gamis-b']);
    });

    it('pages 24 products at a time and keeps the filters in the page links', function () {
        $category = Category::factory()->create(['slug' => 'gamis']);
        foreach (range(1, 25) as $i) {
            shelfProduct("Gamis {$i}", $category, attributes: ['published_at' => now()->subMinutes($i)]);
        }

        $this->get('/c/gamis?color=HTM')->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 24)
            ->where('products.current_page', 1)
            ->where('products.last_page', 2)
            ->where('products.total', 25));

        expect(shelfSlugs($this->get('/c/gamis?color=HTM&page=2')))->toBe(['gamis-25']);
    });

    it('offers the sizes and colours that exist in the category as filter choices', function () {
        $category = Category::factory()->create(['slug' => 'gamis']);
        shelfProduct('Gamis A', $category, [['NVY', 'L', 150_000, 5], ['HTM', 'S', 150_000, 5]]);
        shelfProduct('Jaket Lain', Category::factory()->create(), [['MRH', 'XL', 150_000, 5]]);

        $this->get('/c/gamis')->assertInertia(fn (Assert $page) => $page
            ->where('facets.sizes', [['value' => 'S', 'label' => 'S'], ['value' => 'L', 'label' => 'L']])
            ->where('facets.colors', [
                ['value' => 'HTM', 'label' => 'Hitam', 'hex_color' => '#000000'],
                ['value' => 'NVY', 'label' => 'Navy', 'hex_color' => '#1F2A44'],
            ]));
    });

    it('ignores junk in the query string instead of failing', function () {
        $category = Category::factory()->create(['slug' => 'gamis']);
        shelfProduct('Gamis A', $category);

        $this->get('/c/gamis?sort=;drop&min_price=abc&size[]=<b>&page=-3&in_stock=maybe&q[]=x')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('products.total', 1)->where('filters.sort', 'newest'));
    });
});

describe('search page', function () {
    it('finds products by word prefix, typo, SKU and category name', function () {
        $mukena = Category::factory()->create(['name' => 'Mukena', 'slug' => 'mukena']);
        shelfProduct('Gamis Katun Nadia');
        shelfProduct('Kemeja Flanel Pria');
        shelfProduct('Set Bali Premium', $mukena);
        $jaket = shelfProduct('Jaket Denim');

        expect(shelfSlugs($this->get('/search?q=gam')))->toBe(['gamis-katun-nadia'])
            ->and(shelfSlugs($this->get('/search?q=gamys')))->toBe(['gamis-katun-nadia'])
            ->and(shelfSlugs($this->get('/search?q=kemja')))->toBe(['kemeja-flanel-pria'])
            ->and(shelfSlugs($this->get('/search?q=mukena')))->toBe(['set-bali-premium'])
            ->and(shelfSlugs($this->get('/search?q='.urlencode(firstVariantOf($jaket)->sku))))->toBe(['jaket-denim'])
            ->and(shelfSlugs($this->get('/search?q=sepatu')))->toBe([]);
    });

    it('puts the closest name first when sorted by relevance', function () {
        shelfProduct('Kerudung Hitam Polos', attributes: ['published_at' => now()]);
        shelfProduct('Hitam', attributes: ['published_at' => now()->subDays(9)]);

        $this->get('/search?q=hitam')->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Search/Index')
            ->where('filters.sort', 'relevance')
            ->where('products.data.0.slug', 'hitam'));
    });

    it('treats search syntax characters as plain text', function () {
        shelfProduct('Gamis Katun');

        foreach (['gamis & !', "'\\", '%_', '):*|', 'gamis:*'] as $q) {
            $this->get('/search?q='.urlencode($q))->assertOk();
        }
        expect(shelfSlugs($this->get('/search?q='.urlencode('%'))))->toBe([]);
    });

    it('narrows by category (with subcategories) and by gender', function () {
        $women = Category::factory()->create(['slug' => 'wanita', 'gender' => 'women']);
        $gamis = Category::factory()->create(['slug' => 'gamis', 'gender' => 'women', 'parent_id' => $women->id]);
        $men = Category::factory()->create(['slug' => 'pria', 'gender' => 'men']);
        $bags = Category::factory()->create(['slug' => 'tas', 'gender' => 'unisex']);
        shelfProduct('Gamis Katun', $gamis);
        shelfProduct('Kemeja Katun', $men);
        shelfProduct('Tas Katun', $bags);

        expect(shelfSlugs($this->get('/search?q=katun&category=wanita')))->toBe(['gamis-katun'])
            ->and(shelfSlugs($this->get('/search?q=katun&gender=men')))->toEqualCanonicalizing(['kemeja-katun', 'tas-katun'])
            ->and(shelfSlugs($this->get('/search')))->toHaveCount(3);
    });
});

describe('category menu in the store header', function () {
    it('shares active categories with their active children on storefront pages', function () {
        $women = Category::factory()->create(['name' => 'Wanita', 'slug' => 'wanita']);
        Category::factory()->create(['name' => 'Gamis', 'slug' => 'gamis', 'parent_id' => $women->id]);
        Category::factory()->create(['name' => 'Lama', 'slug' => 'lama', 'parent_id' => $women->id, 'is_active' => false]);

        $this->get('/search')->assertInertia(fn (Assert $page) => $page->where('store.categories', [
            ['name' => 'Wanita', 'slug' => 'wanita', 'children' => [['name' => 'Gamis', 'slug' => 'gamis']]],
        ]));
    });

    it('refreshes the cached menu as soon as an admin changes a category', function () {
        $this->get('/search')->assertInertia(fn (Assert $page) => $page->where('store.categories', []));

        app(CategoryEditor::class)->create(new CategoryData(name: 'Sepatu', slug: 'sepatu', parentId: null, gender: 'unisex', sortOrder: 0, isActive: true, requiresSizeChart: true));

        $this->get('/search')->assertInertia(fn (Assert $page) => $page->where('store.categories.0.slug', 'sepatu'));
    });
});
