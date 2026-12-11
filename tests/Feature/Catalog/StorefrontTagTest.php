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

describe('tag shelves on the home page', function () {
    it('shows a shelf for each tag placed on the home page, in the chosen order', function () {
        $lebaran = Tag::factory()->create(['name' => 'Koleksi Lebaran', 'slug' => 'lebaran', 'home_position' => 2]);
        $best = Tag::factory()->create(['name' => 'Best Seller', 'slug' => 'best-seller', 'home_position' => 1]);
        $hidden = Tag::factory()->create(['name' => 'Bahan katun']);
        $empty = Tag::factory()->create(['name' => 'Segera hadir', 'home_position' => 3]);
        taggedProduct('gamis-lebaran', [$lebaran, $hidden]);
        taggedProduct('mukena-lebaran', [$lebaran]);
        taggedProduct('kemeja-laris', [$best]);
        taggedProduct('draft-laris', [$best, $empty], status: 'draft');

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('tag_shelves', 2)
            ->where('tag_shelves.0.tag', ['name' => 'Best Seller', 'slug' => 'best-seller'])
            ->where('tag_shelves.0.products', fn ($cards) => collect($cards)->pluck('slug')->all() === ['kemeja-laris'])
            ->where('tag_shelves.1.tag.slug', 'lebaran')
            ->where('tag_shelves.1.products', fn ($cards) => collect($cards)->pluck('slug')->sort()->values()->all() === ['gamis-lebaran', 'mukena-lebaran']));
    });

    it('shows at most four shelves', function () {
        foreach (range(1, 5) as $position) {
            $tag = Tag::factory()->create(['home_position' => $position]);
            taggedProduct("produk-{$position}", [$tag]);
        }

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('tag_shelves', 4));
    });
});
