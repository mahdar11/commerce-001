<?php

declare(strict_types=1);

use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\Tag;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
});

function tagAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** @param array<string, mixed> $override */
function taggedProductInput(array $override = []): array
{
    return ['name' => 'Gamis Katun', 'code' => 'GMS-0001', 'slug' => '', 'category_id' => null, 'size_chart_id' => null, ...$override];
}

describe('managing tags (FR-04)', function () {
    it('lists tags by name with how many products carry them', function () {
        $lebaran = Tag::factory()->create(['name' => 'Lebaran', 'show_badge' => true]);
        $best = Tag::factory()->create(['name' => 'Best Seller']);
        $lebaran->products()->attach(Product::factory()->count(2)->create());

        $this->actingAs(tagAdmin(), 'admin')->get('/admin/tags')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Admin/Tags/Index')
                ->has('tags', 2)
                ->where('tags.0', ['id' => $best->id, 'name' => 'Best Seller', 'slug' => 'best-seller', 'show_badge' => false, 'home_position' => null, 'products_count' => 0])
                ->where('tags.1.name', 'Lebaran')
                ->where('tags.1.show_badge', true)
                ->where('tags.1.products_count', 2));
    });

    it('creates a tag, deriving the slug from the name', function () {
        $this->actingAs(tagAdmin(), 'admin')
            ->post('/admin/tags', ['name' => '  Koleksi Lebaran 2027 ', 'slug' => '', 'show_badge' => true])
            ->assertRedirect('/admin/tags')
            ->assertSessionHas('flash.success', 'Tag Koleksi Lebaran 2027 disimpan.');

        expect(Tag::sole()->only(['name', 'slug', 'show_badge']))->toBe(['name' => 'Koleksi Lebaran 2027', 'slug' => 'koleksi-lebaran-2027', 'show_badge' => true]);
    });

    it('validates the tag', function (array $input, string $field) {
        Tag::factory()->create(['name' => 'Best Seller', 'slug' => 'best-seller']);

        $this->actingAs(tagAdmin(), 'admin')
            ->post('/admin/tags', ['name' => 'Lebaran', ...$input])
            ->assertSessionHasErrors($field);
    })->with([
        'no name' => [['name' => ''], 'name'],
        'name too long' => [['name' => str_repeat('a', 41)], 'name'],
        'same name, other case' => [['name' => 'best seller'], 'name'],
        'slug taken' => [['slug' => 'best-seller'], 'slug'],
        'bad slug' => [['slug' => 'Best Seller!'], 'slug'],
        'home position zero' => [['home_position' => 0], 'home_position'],
        'home position too big' => [['home_position' => 100], 'home_position'],
    ]);

    it('places a tag on the home page and takes it off again', function () {
        $tag = Tag::factory()->create(['name' => 'Lebaran']);

        $this->actingAs(tagAdmin(), 'admin')
            ->put("/admin/tags/{$tag->id}", ['name' => 'Lebaran', 'slug' => 'lebaran', 'home_position' => '1'])
            ->assertSessionHasNoErrors();
        expect($tag->refresh()->home_position)->toBe(1);

        $this->actingAs(tagAdmin(), 'admin')
            ->put("/admin/tags/{$tag->id}", ['name' => 'Lebaran', 'slug' => 'lebaran', 'home_position' => ''])
            ->assertSessionHasNoErrors();
        expect($tag->refresh()->home_position)->toBeNull();
    });

    it('renames a tag and turns its badge off', function () {
        $tag = Tag::factory()->create(['name' => 'Lebaran', 'show_badge' => true]);

        $this->actingAs(tagAdmin(), 'admin')
            ->put("/admin/tags/{$tag->id}", ['name' => 'Lebaran 2027', 'slug' => 'lebaran-2027', 'show_badge' => false])
            ->assertRedirect('/admin/tags');

        expect($tag->refresh()->only(['name', 'slug', 'show_badge']))->toBe(['name' => 'Lebaran 2027', 'slug' => 'lebaran-2027', 'show_badge' => false]);
    });

    it('deletes a tag and takes it off its products, keeping the products', function () {
        $tag = Tag::factory()->create(['name' => 'Lebaran']);
        $product = Product::factory()->create();
        $tag->products()->attach($product);

        $this->actingAs(tagAdmin(), 'admin')->delete("/admin/tags/{$tag->id}")
            ->assertRedirect('/admin/tags')
            ->assertSessionHas('flash.success', 'Tag Lebaran dihapus dari 1 produk.');

        expect(Tag::count())->toBe(0)
            ->and($product->refresh()->exists)->toBeTrue()
            ->and($product->tags()->count())->toBe(0);
    });

    it('is for super admin and catalog admin (catalog.manage)', function (AdminRole $role, int $status) {
        $this->actingAs(tagAdmin($role), 'admin')->get('/admin/tags')->assertStatus($status);
    })->with([
        'catalog admin' => [AdminRole::CatalogAdmin, 200],
        'super admin' => [AdminRole::SuperAdmin, 200],
        'order admin' => [AdminRole::OrderAdmin, 403],
        'warehouse' => [AdminRole::WarehouseStaff, 403],
    ]);
});

describe('tagging products (FR-04)', function () {
    it('offers the tags on the product form and shows the chosen ones', function () {
        $best = Tag::factory()->create(['name' => 'Best Seller']);
        Tag::factory()->create(['name' => 'Lebaran']);
        $product = Product::factory()->create();
        $product->tags()->attach($best);

        $this->actingAs(tagAdmin(), 'admin')->get("/admin/products/{$product->id}/edit")
            ->assertInertia(fn ($page) => $page
                ->where('product.tag_ids', [$best->id])
                ->where('options.tags.0', ['id' => $best->id, 'name' => 'Best Seller'])
                ->has('options.tags', 2));

        $this->actingAs(tagAdmin(), 'admin')->get('/admin/products/create')
            ->assertInertia(fn ($page) => $page->has('options.tags', 2));
    });

    it('tags a new product', function () {
        $lebaran = Tag::factory()->create(['name' => 'Lebaran']);

        $this->actingAs(tagAdmin(), 'admin')
            ->post('/admin/products', taggedProductInput(['tag_ids' => [$lebaran->id]]))
            ->assertSessionHasNoErrors();

        expect(Product::sole()->tags->pluck('name')->all())->toBe(['Lebaran']);
    });

    it('replaces the tags of a product, and an empty list clears them', function () {
        [$lebaran, $best, $promo] = Tag::factory()->count(3)->create()->all();
        $product = Product::factory()->create(['code' => 'GMS-0001', 'slug' => 'gamis-katun', 'status' => 'draft']);
        $product->tags()->attach([$lebaran->id, $best->id]);

        $this->actingAs(tagAdmin(), 'admin')
            ->put("/admin/products/{$product->id}", taggedProductInput(['slug' => 'gamis-katun', 'tag_ids' => [$best->id, $promo->id]]))
            ->assertSessionHasNoErrors();
        expect($product->tags()->pluck('tags.id')->sort()->values()->all())->toBe([$best->id, $promo->id]);

        $this->actingAs(tagAdmin(), 'admin')
            ->put("/admin/products/{$product->id}", taggedProductInput(['slug' => 'gamis-katun', 'tag_ids' => []]))
            ->assertSessionHasNoErrors();
        expect($product->tags()->count())->toBe(0);
    });

    it('leaves the tags alone when the form does not send them', function () {
        $tag = Tag::factory()->create();
        $product = Product::factory()->create(['code' => 'GMS-0001', 'slug' => 'gamis-katun', 'status' => 'draft']);
        $product->tags()->attach($tag);

        $this->actingAs(tagAdmin(), 'admin')
            ->put("/admin/products/{$product->id}", taggedProductInput(['slug' => 'gamis-katun']))
            ->assertSessionHasNoErrors();

        expect($product->tags()->count())->toBe(1);
    });

    it('validates the chosen tags', function (Closure $tagIds) {
        $this->actingAs(tagAdmin(), 'admin')
            ->post('/admin/products', taggedProductInput(['tag_ids' => $tagIds()]))
            ->assertSessionHasErrors('tag_ids');

        expect(Product::count())->toBe(0);
    })->with([
        'unknown tag' => [fn () => [999_999]],
        'too many' => [fn () => Tag::factory()->count(11)->create()->modelKeys()],
        'not a list' => [fn () => 'lebaran'],
    ]);
});
