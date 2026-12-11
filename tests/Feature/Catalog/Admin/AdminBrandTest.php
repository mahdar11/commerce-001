<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Infrastructure\Models\Brand;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    config(['catalog.images.disk' => 'catalog-images']);
    $this->disk = Storage::fake('catalog-images');
});

function brandAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

describe('managing brands (FR-04)', function () {
    it('lists brands by name with how many products use them', function () {
        $zahra = Brand::factory()->create(['name' => 'Zahra']);
        $amira = Brand::factory()->create(['name' => 'Amira']);
        Product::factory()->count(2)->create(['brand_id' => $zahra->id]);

        $this->actingAs(brandAdmin(), 'admin')->get('/admin/brands')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Admin/Brands/Index')
                ->has('brands', 2)
                ->where('brands.0.id', $amira->id)
                ->where('brands.0.products_count', 0)
                ->where('brands.0.logo_url', null)
                ->where('brands.1.name', 'Zahra')
                ->where('brands.1.products_count', 2));
    });

    it('creates a brand, deriving the slug from the name', function () {
        $this->actingAs(brandAdmin(), 'admin')
            ->post('/admin/brands', ['name' => '  Rumah Mukena  ', 'slug' => ''])
            ->assertRedirect('/admin/brands')
            ->assertSessionHas('flash.success', 'Brand Rumah Mukena disimpan.');

        expect(Brand::sole()->only(['name', 'slug', 'logo_path']))->toBe(['name' => 'Rumah Mukena', 'slug' => 'rumah-mukena', 'logo_path' => null]);
    });

    it('re-encodes the logo to WebP under a random name (T11)', function () {
        $this->actingAs(brandAdmin(), 'admin')
            ->post('/admin/brands', ['name' => 'Zahra', 'logo' => UploadedFile::fake()->image('logo zahra.png', 1200, 600)])
            ->assertSessionHasNoErrors();

        $path = (string) Brand::sole()->logo_path;
        expect($path)->toMatch('#^brands/[0-9a-z]{26}\.webp$#')->not->toContain('zahra');
        $this->disk->assertExists($path);
        [$width, $height, $type] = getimagesizefromstring((string) $this->disk->get($path));
        expect($type)->toBe(IMAGETYPE_WEBP)->and(max($width, $height))->toBe(400);
    });

    it('refuses a logo that is not an image', function () {
        $this->actingAs(brandAdmin(), 'admin')
            ->post('/admin/brands', ['name' => 'Zahra', 'logo' => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;')])
            ->assertSessionHasErrors('logo');

        expect(Brand::count())->toBe(0)->and($this->disk->allFiles())->toBe([]);
    });

    it('replaces or removes the logo and cleans up the old file', function () {
        $admin = brandAdmin();
        $this->actingAs($admin, 'admin')->post('/admin/brands', ['name' => 'Zahra', 'logo' => UploadedFile::fake()->image('a.png', 200, 200)]);
        $brand = Brand::sole();
        $first = (string) $brand->logo_path;

        $this->actingAs($admin, 'admin')
            ->put("/admin/brands/{$brand->id}", ['name' => 'Zahra Hijab', 'slug' => 'zahra', 'logo' => UploadedFile::fake()->image('b.png', 200, 200)])
            ->assertRedirect('/admin/brands');
        $second = (string) $brand->refresh()->logo_path;
        expect($brand->name)->toBe('Zahra Hijab')->and($second)->not->toBe($first);
        $this->disk->assertMissing($first);
        $this->disk->assertExists($second);

        $this->actingAs($admin, 'admin')->put("/admin/brands/{$brand->id}", ['name' => 'Zahra Hijab', 'slug' => 'zahra', 'remove_logo' => true]);
        expect($brand->refresh()->logo_path)->toBeNull();
        $this->disk->assertMissing($second);
    });

    it('keeps names and slugs unique, ignoring letter case', function () {
        Brand::factory()->create(['name' => 'Zahra', 'slug' => 'zahra']);

        $this->actingAs(brandAdmin(), 'admin')
            ->post('/admin/brands', ['name' => 'ZAHRA', 'slug' => 'zahra'])
            ->assertSessionHasErrors(['name', 'slug']);
        $this->actingAs(brandAdmin(), 'admin')
            ->post('/admin/brands', ['name' => 'Amira', 'slug' => 'Amira Baru!'])
            ->assertSessionHasErrors(['slug' => 'Slug hanya huruf kecil, angka, dan tanda hubung.']);
    });

    it('deletes an unused brand with its logo but refuses one that products still use', function () {
        $admin = brandAdmin();
        $this->actingAs($admin, 'admin')->post('/admin/brands', ['name' => 'Zahra', 'logo' => UploadedFile::fake()->image('a.png', 200, 200)]);
        $unused = Brand::sole();
        $used = Brand::factory()->create(['name' => 'Amira']);
        Product::factory()->create(['brand_id' => $used->id])->delete(); // produk terhapus lunak tetap dihitung

        $this->actingAs($admin, 'admin')->delete("/admin/brands/{$used->id}")
            ->assertSessionHasErrors(['brand' => 'Brand masih dipakai 1 produk. Ganti brand produk itu dulu.']);
        $this->actingAs($admin, 'admin')->delete("/admin/brands/{$unused->id}")->assertRedirect('/admin/brands');

        expect(Brand::pluck('name')->all())->toBe(['Amira'])->and($this->disk->allFiles())->toBe([]);
    });

    it('is for the catalog team only', function (AdminRole $role, int $status) {
        $this->actingAs(brandAdmin($role), 'admin')->get('/admin/brands')->assertStatus($status);
    })->with([
        'catalog admin' => [AdminRole::CatalogAdmin, 200],
        'super admin' => [AdminRole::SuperAdmin, 200],
        'order admin' => [AdminRole::OrderAdmin, 403],
        'warehouse' => [AdminRole::WarehouseStaff, 403],
    ]);
});

describe('brand on the product form', function () {
    it('offers brands and saves the chosen one, or none', function () {
        $brand = Brand::factory()->create(['name' => 'Zahra']);
        $product = Product::factory()->create(['status' => 'draft', 'code' => 'GMS-01', 'slug' => 'gamis-01']);
        $admin = brandAdmin();

        $this->actingAs($admin, 'admin')->get("/admin/products/{$product->id}/edit")
            ->assertInertia(fn ($page) => $page->where('options.brands', [['id' => $brand->id, 'name' => 'Zahra']])->where('product.brand_id', null));

        $input = ['name' => $product->name, 'code' => 'GMS-01', 'slug' => 'gamis-01', 'brand_id' => $brand->id];
        $this->actingAs($admin, 'admin')->put("/admin/products/{$product->id}", $input)->assertSessionHasNoErrors();
        expect($product->refresh()->brand_id)->toBe($brand->id);

        $this->actingAs($admin, 'admin')->put("/admin/products/{$product->id}", [...$input, 'brand_id' => null])->assertSessionHasNoErrors();
        expect($product->refresh()->brand_id)->toBeNull();

        $this->actingAs($admin, 'admin')->put("/admin/products/{$product->id}", [...$input, 'brand_id' => 999_999])->assertSessionHasErrors('brand_id');
    });
});
