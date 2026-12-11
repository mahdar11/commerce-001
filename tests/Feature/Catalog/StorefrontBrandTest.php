<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Infrastructure\Models\Brand;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;

beforeEach(function () {
    config(['catalog.images.disk' => 'catalog-images']);
    Storage::fake('catalog-images');
});

function brandedProduct(Brand $brand, string $slug, string $status = 'active', int $price = 150_000): Product
{
    $variant = sellableVariant(5, $price, ['slug' => $slug, 'name' => ucwords(str_replace('-', ' ', $slug)), 'brand_id' => $brand->id]);
    $product = Product::findOrFail($variant->product_id);
    if ($status !== 'active') {
        $product->update(['status' => $status]);
    }

    return $product;
}

it('lists the active products of a brand with the usual filters', function () {
    $zahra = Brand::factory()->create(['name' => 'Zahra', 'slug' => 'zahra', 'logo_path' => 'brands/logo.webp']);
    $other = Brand::factory()->create(['name' => 'Amira', 'slug' => 'amira']);
    brandedProduct($zahra, 'gamis-zahra');
    brandedProduct($zahra, 'mukena-zahra', price: 250_000);
    brandedProduct($zahra, 'draft-zahra', status: 'draft');
    brandedProduct($other, 'gamis-amira');

    $this->get('/b/zahra')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Brand/Show')
            ->where('brand.name', 'Zahra')
            ->where('brand.slug', 'zahra')
            ->where('brand.logo_url', Storage::disk('catalog-images')->url('brands/logo.webp'))
            ->has('products.data', 2)
            ->where('products.total', 2)
            ->has('facets.sizes')
            ->has('filters'));

    $this->get('/b/zahra?max_price=200000')
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.slug', 'gamis-zahra'));
});

it('answers 404 for an unknown brand', function () {
    $this->get('/b/tidak-ada')->assertNotFound();
});

it('shows the brand on the product page, linking to the brand', function () {
    $zahra = Brand::factory()->create(['name' => 'Zahra', 'slug' => 'zahra']);
    brandedProduct($zahra, 'gamis-zahra');
    sellableVariant(5, 150_000, ['slug' => 'tanpa-brand']);

    $this->get('/p/gamis-zahra')->assertInertia(fn (Assert $page) => $page->where('product.brand', ['name' => 'Zahra', 'slug' => 'zahra']));
    $this->get('/p/tanpa-brand')->assertInertia(fn (Assert $page) => $page->where('product.brand', null));
});

it('finds products by brand name in search', function () {
    $zahra = Brand::factory()->create(['name' => 'Zahra', 'slug' => 'zahra']);
    brandedProduct($zahra, 'gamis-katun');
    sellableVariant(5, 150_000, ['slug' => 'kemeja-linen', 'name' => 'Kemeja Linen']);

    $this->get('/search?q=zahra')
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.slug', 'gamis-katun'));
});

describe('brand filter (FR-08)', function () {
    it('narrows a category to the chosen brands and offers the brands found there', function () {
        $category = Category::factory()->create(['slug' => 'gamis']);
        $zahra = Brand::factory()->create(['name' => 'Zahra', 'slug' => 'zahra']);
        $amira = Brand::factory()->create(['name' => 'Amira', 'slug' => 'amira']);
        $elsewhere = Brand::factory()->create(['name' => 'Lain', 'slug' => 'lain']);
        foreach ([['gamis-zahra', $zahra], ['gamis-amira', $amira], ['gamis-polos', null]] as [$slug, $brand]) {
            sellableVariant(5, 150_000, ['slug' => $slug, 'category_id' => $category->id, 'brand_id' => $brand?->id]);
        }
        sellableVariant(5, 150_000, ['slug' => 'jaket-lain', 'brand_id' => $elsewhere->id]);

        $this->get('/c/gamis')->assertInertia(fn (Assert $page) => $page
            ->where('facets.brands', [['value' => 'amira', 'label' => 'Amira'], ['value' => 'zahra', 'label' => 'Zahra']])
            ->where('products.total', 3));

        $this->get('/c/gamis?brand=zahra,amira')->assertInertia(fn (Assert $page) => $page
            ->where('filters.brand', ['zahra', 'amira'])
            ->where('products.total', 2)
            // Pilihan brand tetap lengkap agar pembeli bisa menambah atau mengganti brand.
            ->has('facets.brands', 2));

        $this->get('/c/gamis?brand=tidak-ada')->assertInertia(fn (Assert $page) => $page->where('products.total', 0));
    });

    it('filters search results by brand', function () {
        $zahra = Brand::factory()->create(['name' => 'Zahra', 'slug' => 'zahra']);
        sellableVariant(5, 150_000, ['slug' => 'gamis-zahra', 'name' => 'Gamis Zahra', 'brand_id' => $zahra->id]);
        sellableVariant(5, 150_000, ['slug' => 'gamis-polos', 'name' => 'Gamis Polos']);

        $this->get('/search?q=gamis&brand=zahra')->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.slug', 'gamis-zahra'));
    });

    it('has no brand filter on the brand page itself', function () {
        $zahra = Brand::factory()->create(['name' => 'Zahra', 'slug' => 'zahra']);
        $amira = Brand::factory()->create(['name' => 'Amira', 'slug' => 'amira']);
        brandedProduct($zahra, 'gamis-zahra');
        brandedProduct($amira, 'gamis-amira');

        $this->get('/b/zahra?brand=amira')->assertInertia(fn (Assert $page) => $page
            ->where('facets.brands', [])
            ->where('filters.brand', [])
            ->where('products.total', 1));
    });
});
