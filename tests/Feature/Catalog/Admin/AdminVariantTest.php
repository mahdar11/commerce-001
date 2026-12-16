<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);

    $size = Attribute::factory()->create(['code' => 'size', 'name' => 'Ukuran']);
    $color = Attribute::factory()->create(['code' => 'color', 'name' => 'Warna', 'type' => 'swatch']);
    $this->sizes = collect(['S', 'M', 'L'])->mapWithKeys(fn (string $v, int $i) => [
        $v => AttributeValue::factory()->for($size)->create(['value' => $v, 'label' => $v, 'sort_order' => $i])->id,
    ]);
    $this->colors = collect(['HTM' => 'Hitam', 'NVY' => 'Navy'])->mapWithKeys(fn (string $label, string $v) => [
        $v => AttributeValue::factory()->for($color)->create(['value' => $v, 'label' => $label])->id,
    ]);
    $this->product = Product::factory()->create(['code' => 'GMS-0001', 'status' => 'draft']);
});

function catalogAdmin(): AdminUser
{
    return AdminUser::factory()->withRole(AdminRole::CatalogAdmin)->withTwoFactorConfirmed()->create();
}

/** Admin yang boleh mengelola katalog tetapi tidak boleh mengubah harga (FSD §8 memisahkan dua izin ini). */
function catalogAdminWithoutPrice(): AdminUser
{
    $role = Role::create(['name' => 'catalog-no-price', 'guard_name' => 'admin']);
    $role->givePermissionTo([AdminPermission::Access->value, AdminPermission::CatalogManage->value]);

    $admin = AdminUser::factory()->withTwoFactorConfirmed()->create();
    $admin->assignRole($role);

    return $admin;
}

describe('generator', function () {
    it('generates one variant per size × color from the admin (FR-05)', function () {
        $this->actingAs(catalogAdmin(), 'admin')
            ->post("/admin/products/{$this->product->id}/variants", [
                'attribute_value_ids' => [...$this->sizes->values(), ...$this->colors->values()],
                'price' => 185000,
                'weight_g' => 700,
            ])
            ->assertRedirect("/admin/products/{$this->product->id}/edit")
            ->assertSessionHas('flash.success', '6 varian baru dibuat.');

        expect(ProductVariant::where('product_id', $this->product->id)->count())->toBe(6)
            ->and(ProductVariant::where('sku', 'GMS-0001-HTM-S')->value('price'))->toBe(185000);
    });

    it('says so when there is no new combination', function () {
        $input = ['attribute_value_ids' => [$this->sizes['S'], $this->colors['HTM']], 'price' => 185000, 'weight_g' => 700];
        $admin = catalogAdmin();

        $this->actingAs($admin, 'admin')->post("/admin/products/{$this->product->id}/variants", $input);
        $this->actingAs($admin, 'admin')->post("/admin/products/{$this->product->id}/variants", $input)
            ->assertSessionHas('flash.success', 'Tidak ada kombinasi baru; semua varian sudah ada.');

        expect(ProductVariant::count())->toBe(1);
    });

    it('validates the generator input', function (Closure $input, string $field) {
        $this->actingAs(catalogAdmin(), 'admin')
            ->post("/admin/products/{$this->product->id}/variants", $input($this))
            ->assertSessionHasErrors($field);

        expect(ProductVariant::count())->toBe(0);
    })->with([
        'no values' => [fn ($t) => ['attribute_value_ids' => [], 'price' => 1000, 'weight_g' => 100], 'attribute_value_ids'],
        'unknown value' => [fn ($t) => ['attribute_value_ids' => [999_999], 'price' => 1000, 'weight_g' => 100], 'attribute_value_ids.0'],
        'negative price' => [fn ($t) => ['attribute_value_ids' => [$t->sizes['S']], 'price' => -1, 'weight_g' => 100], 'price'],
        'zero weight' => [fn ($t) => ['attribute_value_ids' => [$t->sizes['S']], 'price' => 1000, 'weight_g' => 0], 'weight_g'],
    ]);

    it('turns a domain refusal into a form error, e.g. a product without code', function () {
        $product = Product::factory()->create(['code' => null]);

        $this->actingAs(catalogAdmin(), 'admin')
            ->post("/admin/products/{$product->id}/variants", ['attribute_value_ids' => [$this->sizes['S']], 'price' => 1000, 'weight_g' => 100])
            ->assertSessionHasErrors('variants');
    });

    it('needs the price permission because the generator sets prices', function () {
        $this->actingAs(catalogAdminWithoutPrice(), 'admin')
            ->post("/admin/products/{$this->product->id}/variants", ['attribute_value_ids' => [$this->sizes['S']], 'price' => 1000, 'weight_g' => 100])
            ->assertForbidden();

        expect(ProductVariant::count())->toBe(0);
    });
});

describe('edit a variant', function () {
    beforeEach(function () {
        $this->variant = ProductVariant::factory()->for($this->product)->create(['price' => 150000, 'weight_g' => 500, 'status' => 'active']);
    });

    it('updates price, compare-at price, weight and status', function () {
        $this->actingAs(catalogAdmin(), 'admin')
            ->patch("/admin/variants/{$this->variant->id}", ['price' => 140000, 'compare_at_price' => 175000, 'weight_g' => 650, 'status' => 'inactive'])
            ->assertRedirect("/admin/products/{$this->product->id}/edit")
            ->assertSessionHasNoErrors();

        $this->variant->refresh();
        expect($this->variant->price)->toBe(140000)
            ->and($this->variant->compare_at_price)->toBe(175000)
            ->and($this->variant->weight_g)->toBe(650)
            ->and($this->variant->status)->toBe('inactive');
    });

    it('requires the compare-at price to be higher than the price', function (int $compareAt) {
        $this->actingAs(catalogAdmin(), 'admin')
            ->patch("/admin/variants/{$this->variant->id}", ['price' => 150000, 'compare_at_price' => $compareAt, 'weight_g' => 500, 'status' => 'active'])
            ->assertSessionHasErrors('compare_at_price');
    })->with([150000, 100000]);

    it('lets an admin without the price permission change weight and status only', function () {
        $admin = catalogAdminWithoutPrice();

        $this->actingAs($admin, 'admin')
            ->patch("/admin/variants/{$this->variant->id}", ['price' => 150000, 'compare_at_price' => null, 'weight_g' => 800, 'status' => 'active'])
            ->assertSessionHasNoErrors();
        expect($this->variant->refresh()->weight_g)->toBe(800);

        $this->actingAs($admin, 'admin')
            ->patch("/admin/variants/{$this->variant->id}", ['price' => 1, 'compare_at_price' => null, 'weight_g' => 800, 'status' => 'active'])
            ->assertForbidden();
        expect($this->variant->refresh()->price)->toBe(150000);
    });

    it('keeps the last active variant of an active product active', function () {
        $this->product->update(['status' => 'active']);

        $this->actingAs(catalogAdmin(), 'admin')
            ->patch("/admin/variants/{$this->variant->id}", ['price' => 150000, 'compare_at_price' => null, 'weight_g' => 500, 'status' => 'inactive'])
            ->assertSessionHasErrors('status');

        expect($this->variant->refresh()->status)->toBe('active');
    });

    it('is closed to order admins', function () {
        $admin = AdminUser::factory()->withRole(AdminRole::OrderAdmin)->withTwoFactorConfirmed()->create();

        $this->actingAs($admin, 'admin')
            ->patch("/admin/variants/{$this->variant->id}", ['price' => 1, 'compare_at_price' => null, 'weight_g' => 500, 'status' => 'active'])
            ->assertForbidden();
    });

    it('lets the database refuse a compare-at price that is not higher than the price', function () {
        expect(fn () => DB::table('product_variants')->where('id', $this->variant->id)->update(['compare_at_price' => 150000]))
            ->toThrow(QueryException::class, 'product_variants_compare_at_check');
    });
});

describe('delete a variant of a draft product', function () {
    beforeEach(function () {
        $this->variant = ProductVariant::factory()->for($this->product)->create(['sku' => 'GMS-0001-HTM-S']);
        InventoryStock::query()->insert(['variant_id' => $this->variant->id, 'on_hand' => 0, 'reserved' => 0]);
    });

    it('soft-deletes the variant and drops its empty stock row', function () {
        $this->actingAs(catalogAdmin(), 'admin')
            ->delete("/admin/variants/{$this->variant->id}")
            ->assertRedirect("/admin/products/{$this->product->id}/edit")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('flash.success', 'Varian GMS-0001-HTM-S dihapus.');

        expect(ProductVariant::find($this->variant->id))->toBeNull()
            ->and(ProductVariant::withTrashed()->find($this->variant->id)?->trashed())->toBeTrue()
            ->and(InventoryStock::find($this->variant->id))->toBeNull();
    });

    it('no longer lists the deleted variant on the edit page', function () {
        $keep = ProductVariant::factory()->for($this->product)->create(['sku' => 'GMS-0001-HTM-M']);

        $this->actingAs(catalogAdmin(), 'admin')->delete("/admin/variants/{$this->variant->id}");

        $this->actingAs(catalogAdmin(), 'admin')
            ->get("/admin/products/{$this->product->id}/edit")
            ->assertInertia(fn ($page) => $page
                ->has('variants', 1)
                ->where('variants.0.id', $keep->id)
                ->where('product.status', 'draft'));
    });

    it('refuses once the product is no longer a draft', function () {
        $this->product->update(['status' => 'active']);

        $this->actingAs(catalogAdmin(), 'admin')
            ->delete("/admin/variants/{$this->variant->id}")
            ->assertSessionHasErrors(['variant' => 'Varian hanya bisa dihapus selama produk masih draf. Nonaktifkan varian ini bila tidak dijual lagi.']);

        expect(ProductVariant::find($this->variant->id))->not->toBeNull()
            ->and(InventoryStock::find($this->variant->id))->not->toBeNull();
    });

    it('refuses while the variant still has stock', function () {
        InventoryStock::query()->whereKey($this->variant->id)->update(['on_hand' => 2]);

        $this->actingAs(catalogAdmin(), 'admin')
            ->delete("/admin/variants/{$this->variant->id}")
            ->assertSessionHasErrors(['variant' => 'Varian GMS-0001-HTM-S masih punya stok 2. Kosongkan lewat stock opname sebelum menghapusnya.']);

        expect(ProductVariant::find($this->variant->id))->not->toBeNull()
            ->and(InventoryStock::find($this->variant->id)?->on_hand)->toBe(2);
    });

    it('moves photos of the deleted variant to all variants', function () {
        $image = ProductImage::factory()->for($this->product)->create(['variant_id' => $this->variant->id]);

        $this->actingAs(catalogAdmin(), 'admin')->delete("/admin/variants/{$this->variant->id}");

        expect($image->refresh()->variant_id)->toBeNull();
    });

    it('is closed to order admins', function () {
        $admin = AdminUser::factory()->withRole(AdminRole::OrderAdmin)->withTwoFactorConfirmed()->create();

        $this->actingAs($admin, 'admin')
            ->delete("/admin/variants/{$this->variant->id}")
            ->assertForbidden();

        expect(ProductVariant::find($this->variant->id))->not->toBeNull();
    });
});

it('shows variants with readable labels and the attribute options on the edit page', function () {
    $this->actingAs(catalogAdmin(), 'admin')->post("/admin/products/{$this->product->id}/variants", [
        'attribute_value_ids' => [$this->sizes['S'], $this->colors['HTM']], 'price' => 185000, 'weight_g' => 700,
    ]);

    $this->actingAs(catalogAdmin(), 'admin')
        ->get("/admin/products/{$this->product->id}/edit")
        ->assertInertia(fn ($page) => $page
            ->where('variants.0.sku', 'GMS-0001-HTM-S')
            ->where('variants.0.label', 'Hitam / S')
            ->where('variants.0.price', 185000)
            ->where('attributes.0.code', 'color')
            ->where('attributes.1.code', 'size')
            ->has('attributes.1.values', 3));
});
