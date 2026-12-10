<?php

declare(strict_types=1);

use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
});

function categoryAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** @return array<string, mixed> */
function validCategoryInput(array $overrides = []): array
{
    return [
        'name' => 'Gamis',
        'slug' => '',
        'parent_id' => null,
        'gender' => 'women',
        'sort_order' => 0,
        'is_active' => true,
        'requires_size_chart' => true,
        ...$overrides,
    ];
}

it('lists categories as a tree with their product counts', function () {
    $muslim = Category::factory()->create(['name' => 'Busana Muslim', 'sort_order' => 1]);
    $gamis = Category::factory()->create(['name' => 'Gamis', 'parent_id' => $muslim->id]);
    $tas = Category::factory()->create(['name' => 'Tas', 'sort_order' => 2, 'requires_size_chart' => false]);
    Product::factory()->count(2)->create(['category_id' => $gamis->id]);

    $this->actingAs(categoryAdmin(), 'admin')
        ->get('/admin/categories')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Admin/Categories/Index')
            ->has('categories', 3)
            ->where('categories.0.id', $muslim->id)
            ->where('categories.0.depth', 0)
            ->where('categories.1.id', $gamis->id)
            ->where('categories.1.depth', 1)
            ->where('categories.1.products_count', 2)
            ->where('categories.2.id', $tas->id)
            ->where('categories.2.requires_size_chart', false)
        );
});

it('creates a category, deriving the slug from the name', function () {
    $parent = Category::factory()->create(['name' => 'Wanita']);

    $this->actingAs(categoryAdmin(), 'admin')
        ->post('/admin/categories', validCategoryInput(['name' => 'Gamis Syar\'i', 'parent_id' => $parent->id]))
        ->assertRedirect('/admin/categories')
        ->assertSessionHas('flash.success', 'Kategori Gamis Syar\'i disimpan.');

    expect(Category::where('name', 'Gamis Syar\'i')->sole())
        ->slug->toBe('gamis-syari')
        ->parent_id->toBe($parent->id)
        ->gender->toBe('women');
});

it('validates the category form', function (Closure $input, string $field) {
    Category::factory()->create(['slug' => 'tas']);

    $this->actingAs(categoryAdmin(), 'admin')
        ->post('/admin/categories', $input())
        ->assertSessionHasErrors($field);

    expect(Category::count())->toBe(1);
})->with([
    'name missing' => [fn () => validCategoryInput(['name' => '']), 'name'],
    'name too long' => [fn () => validCategoryInput(['name' => str_repeat('a', 121)]), 'name'],
    'slug format' => [fn () => validCategoryInput(['slug' => 'Gamis Baru']), 'slug'],
    'slug taken' => [fn () => validCategoryInput(['slug' => 'tas']), 'slug'],
    'unknown gender' => [fn () => validCategoryInput(['gender' => 'other']), 'gender'],
    'unknown parent' => [fn () => validCategoryInput(['parent_id' => 999999]), 'parent_id'],
    'negative order' => [fn () => validCategoryInput(['sort_order' => -1]), 'sort_order'],
]);

it('updates a category, including whether it needs a size chart', function () {
    $category = Category::factory()->create(['name' => 'Tas', 'slug' => 'tas']);

    $this->actingAs(categoryAdmin(), 'admin')
        ->put("/admin/categories/{$category->id}", validCategoryInput([
            'name' => 'Tas Wanita', 'slug' => 'tas', 'is_active' => false, 'requires_size_chart' => false,
        ]))
        ->assertRedirect('/admin/categories')
        ->assertSessionHasNoErrors();

    expect($category->fresh())
        ->name->toBe('Tas Wanita')
        ->slug->toBe('tas')
        ->is_active->toBeFalse()
        ->requires_size_chart->toBeFalse();
});

it('refuses a parent that would make the tree loop', function (Closure $parent) {
    $root = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $root->id]);
    $grandchild = Category::factory()->create(['parent_id' => $child->id]);

    $this->actingAs(categoryAdmin(), 'admin')
        ->put("/admin/categories/{$root->id}", validCategoryInput([
            'name' => $root->name, 'slug' => $root->slug, 'parent_id' => $parent($root, $grandchild),
        ]))
        ->assertSessionHasErrors(['parent_id' => 'Kategori tidak bisa dipindah ke dirinya sendiri atau ke subkategorinya.']);

    expect($root->fresh()->parent_id)->toBeNull();
})->with([
    'itself' => [fn ($root, $grandchild) => $root->id],
    'a descendant' => [fn ($root, $grandchild) => $grandchild->id],
]);

it('shows the edit form without the category and its descendants as parent options', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $root->id]);
    $other = Category::factory()->create();

    $this->actingAs(categoryAdmin(), 'admin')
        ->get("/admin/categories/{$root->id}/edit")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Admin/Categories/Edit')
            ->where('category.id', $root->id)
            ->has('parents', 1)
            ->where('parents.0.id', $other->id)
        );

    expect($child->exists)->toBeTrue();
});

describe('delete', function () {
    it('deletes an empty category', function () {
        $category = Category::factory()->create(['name' => 'Sandal']);

        $this->actingAs(categoryAdmin(), 'admin')
            ->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('flash.success', 'Kategori Sandal dihapus.');

        expect(Category::count())->toBe(0);
    });

    it('keeps a category that still has subcategories or products', function (Closure $fill, string $message) {
        $category = Category::factory()->create();
        $fill($category);

        $this->actingAs(categoryAdmin(), 'admin')
            ->delete("/admin/categories/{$category->id}")
            ->assertSessionHasErrors(['category' => $message]);

        expect(Category::whereKey($category->id)->exists())->toBeTrue();
    })->with([
        'subcategory' => [fn ($c) => Category::factory()->create(['parent_id' => $c->id]), 'Kategori masih punya subkategori. Pindahkan atau hapus subkategorinya dulu.'],
        'product' => [fn ($c) => Product::factory()->create(['category_id' => $c->id]), 'Kategori masih dipakai 1 produk. Pindahkan produknya dulu, atau nonaktifkan kategorinya.'],
        'archived product' => [fn ($c) => Product::factory()->create(['category_id' => $c->id])->delete(), 'Kategori masih dipakai 1 produk. Pindahkan produknya dulu, atau nonaktifkan kategorinya.'],
    ]);
});

it('is only for admins who manage the catalog (FSD §8)', function () {
    $category = Category::factory()->create();
    $admin = categoryAdmin(AdminRole::OrderAdmin);

    $this->actingAs($admin, 'admin')->get('/admin/categories')->assertForbidden();
    $this->actingAs($admin, 'admin')->post('/admin/categories', validCategoryInput())->assertForbidden();
    $this->actingAs($admin, 'admin')->put("/admin/categories/{$category->id}", validCategoryInput())->assertForbidden();
    $this->actingAs($admin, 'admin')->delete("/admin/categories/{$category->id}")->assertForbidden();

    expect(Category::count())->toBe(1);
});
