<?php

declare(strict_types=1);

use Modules\Catalog\Domain\Enums\ActivationRequirement;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\SizeChart;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(fn () => $this->seed(AdminRbacSeeder::class));

function adminWith(AdminRole $role): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

function validProductInput(array $override = []): array
{
    return [
        'name' => 'Gamis Navy Polos',
        'code' => 'GMS-0001',
        'slug' => '',
        'category_id' => Category::factory()->create()->id,
        'size_chart_id' => null,
        ...$override,
    ];
}

describe('access (FSD §8 RBAC)', function () {
    it('sends guests to the admin login', function () {
        $this->get('/admin/products')->assertRedirect('/admin/login');
    });

    it('lets super admin and catalog admin manage products', function (AdminRole $role) {
        $this->actingAs(adminWith($role), 'admin')->get('/admin/products')->assertOk();
    })->with([AdminRole::SuperAdmin, AdminRole::CatalogAdmin]);

    it('keeps order admin and warehouse staff out of product management', function (AdminRole $role) {
        $admin = adminWith($role);

        $this->actingAs($admin, 'admin')->get('/admin/products')->assertForbidden();
        $this->actingAs($admin, 'admin')->post('/admin/products', validProductInput())->assertForbidden();
        expect(Product::count())->toBe(0);
    })->with([AdminRole::OrderAdmin, AdminRole::WarehouseStaff]);

    it('requires a confirmed 2FA before managing products', function () {
        $admin = AdminUser::factory()->withRole(AdminRole::CatalogAdmin)->create();

        $this->actingAs($admin, 'admin')->get('/admin/products')->assertRedirect('/admin/two-factor/setup');
    });
});

describe('list', function () {
    it('lists products newest first and filters by name or code', function () {
        Product::factory()->create(['name' => 'Mukena Hitam', 'code' => 'MKN-0001']);
        Product::factory()->create(['name' => 'Gamis Navy', 'code' => 'GMS-0001']);

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->get('/admin/products?search=mkn')
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Admin/Products/Index')
                ->where('filters.search', 'mkn')
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Mukena Hitam'));
    });
});

describe('create', function () {
    it('creates a draft product and derives the slug from the name', function () {
        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->post('/admin/products', validProductInput(['status' => 'active']))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $product = Product::sole();
        expect($product->status)->toBe('draft')
            ->and($product->slug)->toBe('gamis-navy-polos')
            ->and($product->code)->toBe('GMS-0001');
    });

    it('validates the product input', function (array $override, string $field) {
        Product::factory()->create(['code' => 'DUP-0001', 'slug' => 'sudah-ada']);

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->post('/admin/products', validProductInput($override))
            ->assertSessionHasErrors($field);

        expect(Product::count())->toBe(1);
    })->with([
        'missing name' => [['name' => ''], 'name'],
        'lowercase code' => [['code' => 'gms-0001'], 'code'],
        'duplicate code' => [['code' => 'DUP-0001'], 'code'],
        'duplicate slug' => [['slug' => 'sudah-ada'], 'slug'],
        'bad slug' => [['slug' => 'Ada Spasi'], 'slug'],
        'unknown category' => [['category_id' => 999_999], 'category_id'],
        'unknown size chart' => [['size_chart_id' => 999_999], 'size_chart_id'],
    ]);
});

describe('edit', function () {
    it('updates a draft product, including its slug', function () {
        $product = Product::factory()->create(['status' => 'draft', 'slug' => 'lama', 'code' => 'GMS-0001']);

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->put("/admin/products/{$product->id}", validProductInput(['name' => 'Gamis Baru', 'slug' => 'gamis-baru']))
            ->assertSessionHasNoErrors();

        expect($product->refresh()->name)->toBe('Gamis Baru')
            ->and($product->slug)->toBe('gamis-baru');
    });

    it('keeps the slug of a product that has been published', function () {
        $product = Product::factory()->create(['status' => 'active', 'slug' => 'publik', 'code' => 'GMS-0001']);

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->put("/admin/products/{$product->id}", validProductInput(['slug' => 'slug-baru']))
            ->assertSessionHasErrors('slug');

        expect($product->refresh()->slug)->toBe('publik');
    });

    it('keeps the product code once variants exist, because it prefixes every sku', function () {
        $product = Product::factory()->create(['status' => 'draft', 'code' => 'GMS-0001']);
        ProductVariant::factory()->for($product)->create();

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->put("/admin/products/{$product->id}", validProductInput(['code' => 'GMS-0002']))
            ->assertSessionHasErrors('code');

        expect($product->refresh()->code)->toBe('GMS-0001');
    });

    it('shows the activation checklist on the edit page', function () {
        $product = Product::factory()->create(['status' => 'draft', 'category_id' => null]);

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->get("/admin/products/{$product->id}/edit")
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Admin/Products/Edit')
                ->where('product.id', $product->id)
                ->where('activation.missing', array_map(fn ($r) => $r->label(), ActivationRequirement::cases())));
    });
});

describe('activate', function () {
    it('activates a complete product', function () {
        $product = Product::factory()->create([
            'status' => 'draft',
            'category_id' => Category::factory()->create()->id,
            'size_chart_id' => SizeChart::factory()->create()->id,
        ]);
        ProductVariant::factory()->for($product)->create(['status' => 'active']);
        ProductImage::factory()->for($product)->create();

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->post("/admin/products/{$product->id}/activate")
            ->assertRedirect("/admin/products/{$product->id}/edit")
            ->assertSessionHas('flash.success');

        expect($product->refresh()->status)->toBe('active');
    });

    it('explains what is missing instead of activating', function () {
        $product = Product::factory()->create(['status' => 'draft']);

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->from("/admin/products/{$product->id}/edit")
            ->post("/admin/products/{$product->id}/activate")
            ->assertRedirect("/admin/products/{$product->id}/edit")
            ->assertSessionHasErrors('activation');

        expect($product->refresh()->status)->toBe('draft');
    });

    it('refuses to activate a product that is already active', function () {
        $product = Product::factory()->create(['status' => 'active']);

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->post("/admin/products/{$product->id}/activate")
            ->assertSessionHasErrors('activation');
    });
});

describe('deactivate and activate again', function () {
    beforeEach(function () {
        $this->product = Product::factory()->create([
            'status' => 'active',
            'category_id' => Category::factory()->create()->id,
            'size_chart_id' => SizeChart::factory()->create()->id,
        ]);
        ProductVariant::factory()->for($this->product)->create(['status' => 'active']);
        ProductImage::factory()->for($this->product)->create();
    });

    it('deactivates an active product so it leaves the store', function () {
        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->post("/admin/products/{$this->product->id}/deactivate")
            ->assertRedirect("/admin/products/{$this->product->id}/edit")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('flash.success', 'Produk dinonaktifkan dan tidak tampil lagi di toko.');

        expect($this->product->refresh()->status)->toBe('archived');
        $this->get("/p/{$this->product->slug}")->assertNotFound();
    });

    it('activates the deactivated product again with the same variants', function () {
        $admin = adminWith(AdminRole::CatalogAdmin);
        $this->actingAs($admin, 'admin')->post("/admin/products/{$this->product->id}/deactivate");

        $this->actingAs($admin, 'admin')
            ->post("/admin/products/{$this->product->id}/activate")
            ->assertSessionHasNoErrors();

        expect($this->product->refresh()->status)->toBe('active');
        $this->get("/p/{$this->product->slug}")->assertOk();
    });

    it('refuses to deactivate a draft', function () {
        $draft = Product::factory()->create(['status' => 'draft']);

        $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
            ->post("/admin/products/{$draft->id}/deactivate")
            ->assertSessionHasErrors('activation');

        expect($draft->refresh()->status)->toBe('draft');
    });

    it('tells the edit page which status actions are available', function () {
        $admin = adminWith(AdminRole::CatalogAdmin);

        $this->actingAs($admin, 'admin')
            ->get("/admin/products/{$this->product->id}/edit")
            ->assertInertia(fn ($page) => $page
                ->where('activation.can_activate', false)
                ->where('activation.can_deactivate', true));

        $this->actingAs($admin, 'admin')->post("/admin/products/{$this->product->id}/deactivate");

        $this->actingAs($admin, 'admin')
            ->get("/admin/products/{$this->product->id}/edit")
            ->assertInertia(fn ($page) => $page
                ->where('product.status_label', 'Nonaktif')
                ->where('activation.can_activate', true)
                ->where('activation.can_deactivate', false));
    });

    it('is closed to order admins', function () {
        $this->actingAs(adminWith(AdminRole::OrderAdmin), 'admin')
            ->post("/admin/products/{$this->product->id}/deactivate")
            ->assertForbidden();

        expect($this->product->refresh()->status)->toBe('active');
    });
});

it('offers categories as an indented tree on the create page', function () {
    $women = Category::factory()->create(['name' => 'Pakaian Wanita', 'sort_order' => 1]);
    Category::factory()->create(['name' => 'Gamis', 'parent_id' => $women->id]);
    Category::factory()->create(['name' => 'Tas', 'sort_order' => 2]);

    $this->actingAs(adminWith(AdminRole::CatalogAdmin), 'admin')
        ->get('/admin/products/create')
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Admin/Products/Create')
            ->where('options.categories', fn ($categories) => collect($categories)->pluck('label')->all() === ['Pakaian Wanita', '— Gamis', 'Tas']));
});
