<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\Tag;

function taggedProduct(string $slug, array $tags, string $status = 'active', int $price = 150_000): Product
{
    $variant = sellableVariant(5, $price, ['slug' => $slug, 'name' => ucwords(str_replace('-', ' ', $slug))]);
    $product = Product::findOrFail($variant->product_id);
    $product->tags()->attach(array_map(fn (Tag $tag) => $tag->id, $tags));
    if ($status !== 'active') {
        $product->update(['status' => $status]);
    }

    return $product;
}

it('lists the active products of a tag with the usual filters', function () {
    $lebaran = Tag::factory()->create(['name' => 'Lebaran', 'slug' => 'lebaran']);
    $other = Tag::factory()->create(['name' => 'Best Seller']);
    taggedProduct('gamis-lebaran', [$lebaran]);
    taggedProduct('mukena-lebaran', [$lebaran, $other], price: 250_000);
    taggedProduct('draft-lebaran', [$lebaran], status: 'draft');
    taggedProduct('kemeja-laris', [$other]);

    $this->get('/t/lebaran')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Tag/Show')
            ->where('tag', ['name' => 'Lebaran', 'slug' => 'lebaran'])
            ->has('products.data', 2)
            ->where('products.total', 2)
            ->has('facets.sizes')
            ->has('filters'));

    $this->get('/t/lebaran?max_price=200000')
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.slug', 'gamis-lebaran'));
});

it('answers 404 for an unknown tag', function () {
    $this->get('/t/tidak-ada')->assertNotFound();
});

it('shows the tags on the product page, linking to each tag', function () {
    $best = Tag::factory()->create(['name' => 'Best Seller', 'slug' => 'best-seller']);
    $lebaran = Tag::factory()->create(['name' => 'Lebaran', 'slug' => 'lebaran']);
    taggedProduct('gamis-katun', [$lebaran, $best]);

    $this->get('/p/gamis-katun')->assertInertia(fn (Assert $page) => $page
        ->where('product.tags', [['name' => 'Best Seller', 'slug' => 'best-seller'], ['name' => 'Lebaran', 'slug' => 'lebaran']]));
});

it('puts badge tags on the product cards, at most two', function () {
    $tags = [
        Tag::factory()->create(['name' => 'Lebaran', 'show_badge' => true]),
        Tag::factory()->create(['name' => 'Best Seller', 'show_badge' => true]),
        Tag::factory()->create(['name' => 'Baru', 'show_badge' => true]),
        Tag::factory()->create(['name' => 'Bahan katun', 'show_badge' => false]),
    ];
    taggedProduct('gamis-katun', $tags);
    taggedProduct('kemeja-linen', []);

    $this->get('/search?q=gamis')->assertInertia(fn (Assert $page) => $page->where('products.data.0.badges', ['Baru', 'Best Seller']));
    $this->get('/search?q=kemeja')->assertInertia(fn (Assert $page) => $page->where('products.data.0.badges', []));
});

it('finds products by tag name in search', function () {
    $lebaran = Tag::factory()->create(['name' => 'Lebaran']);
    taggedProduct('gamis-katun', [$lebaran]);
    taggedProduct('kemeja-linen', []);

    $this->get('/search?q=lebaran')
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.slug', 'gamis-katun'));
});
