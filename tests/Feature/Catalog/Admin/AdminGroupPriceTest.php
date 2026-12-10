<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    $this->product = Product::factory()->create(['name' => 'Gamis Syari']);
    $this->s = ProductVariant::factory()->for($this->product)->create(['sku' => 'GMS-S', 'price' => 150_000]);
    $this->m = ProductVariant::factory()->for($this->product)->create(['sku' => 'GMS-M', 'price' => 160_000]);
});

function priceAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** @return list<array{variant_id: int, min_qty: int, price: int}> */
function storedTiers(): array
{
    return DB::table('variant_group_prices')->orderBy('variant_id')->orderBy('min_qty')
        ->get(['variant_id', 'min_qty', 'price'])
        ->map(fn ($row) => (array) $row)->all();
}

function tierPayload(array $variantIds, array $tiers): array
{
    return [
        'variant_ids' => $variantIds,
        'tiers' => array_map(fn (int $minQty, int $price) => ['min_qty' => $minQty, 'price' => $price], array_keys($tiers), $tiers),
    ];
}

it('shows the variants with their reseller tiers (FR-21)', function () {
    DB::table('variant_group_prices')->insert([
        'variant_id' => $this->s->id, 'customer_group_id' => DB::table('customer_groups')->where('code', 'reseller')->value('id'),
        'min_qty' => 12, 'price' => 110_000, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs(priceAdmin(), 'admin')
        ->get("/admin/products/{$this->product->id}/group-prices")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Admin/Products/GroupPrices')
            ->where('product.name', 'Gamis Syari')
            ->where('group.name', 'Reseller')
            ->has('variants', 2)
            ->where('variants.0.sku', 'GMS-S')
            ->where('variants.0.price', 150_000)
            ->where('variants.0.tiers', [['min_qty' => 12, 'price' => 110_000]])
            ->where('variants.1.tiers', []));
});

it('sets the same tiers on the chosen variants, replacing old ones', function () {
    $admin = priceAdmin();
    $this->actingAs($admin, 'admin')->put("/admin/products/{$this->product->id}/group-prices", tierPayload([$this->s->id], [1 => 140_000]));

    $this->actingAs($admin, 'admin')
        ->put("/admin/products/{$this->product->id}/group-prices", tierPayload([$this->s->id, $this->m->id], [1 => 120_000, 12 => 110_000]))
        ->assertRedirect("/admin/products/{$this->product->id}/group-prices")
        ->assertSessionHas('flash.success', 'Harga reseller untuk 2 varian disimpan.');

    expect(storedTiers())->toBe([
        ['variant_id' => $this->s->id, 'min_qty' => 1, 'price' => 120_000],
        ['variant_id' => $this->s->id, 'min_qty' => 12, 'price' => 110_000],
        ['variant_id' => $this->m->id, 'min_qty' => 1, 'price' => 120_000],
        ['variant_id' => $this->m->id, 'min_qty' => 12, 'price' => 110_000],
    ]);
});

it('removes reseller prices when no tier is sent, leaving other variants alone', function () {
    $admin = priceAdmin();
    $this->actingAs($admin, 'admin')->put("/admin/products/{$this->product->id}/group-prices", tierPayload([$this->s->id, $this->m->id], [1 => 120_000]));

    $this->actingAs($admin, 'admin')
        ->put("/admin/products/{$this->product->id}/group-prices", ['variant_ids' => [$this->s->id], 'tiers' => []])
        ->assertSessionHas('flash.success', 'Harga reseller untuk 1 varian dihapus; varian itu kembali ke harga retail.');

    expect(storedTiers())->toBe([['variant_id' => $this->m->id, 'min_qty' => 1, 'price' => 120_000]]);
});

it('refuses a reseller price above the retail price of any chosen variant (FSD §12)', function () {
    $this->actingAs(priceAdmin(), 'admin')
        ->put("/admin/products/{$this->product->id}/group-prices", tierPayload([$this->s->id, $this->m->id], [1 => 155_000]))
        ->assertSessionHasErrors(['tiers' => 'Harga reseller Rp155.000 lebih mahal dari harga retail GMS-S (Rp150.000).']);

    expect(storedTiers())->toBe([]);
});

it('validates the tiers', function (array $tiers, string $field) {
    $this->actingAs(priceAdmin(), 'admin')
        ->put("/admin/products/{$this->product->id}/group-prices", ['variant_ids' => [$this->s->id], 'tiers' => $tiers])
        ->assertSessionHasErrors($field);

    expect(storedTiers())->toBe([]);
})->with([
    'duplicate minimum' => [[['min_qty' => 6, 'price' => 120_000], ['min_qty' => 6, 'price' => 110_000]], 'tiers.1.min_qty'],
    'zero minimum' => [[['min_qty' => 0, 'price' => 120_000]], 'tiers.0.min_qty'],
    'zero price' => [[['min_qty' => 1, 'price' => 0]], 'tiers.0.price'],
    'bigger order costs more' => [[['min_qty' => 1, 'price' => 110_000], ['min_qty' => 12, 'price' => 120_000]], 'tiers'],
    'too many tiers' => [array_map(fn (int $i) => ['min_qty' => $i, 'price' => 130_000 - $i], range(1, 6)), 'tiers'],
]);

it('only touches variants of this product', function () {
    $foreign = ProductVariant::factory()->create(['price' => 150_000]);

    $this->actingAs(priceAdmin(), 'admin')
        ->put("/admin/products/{$this->product->id}/group-prices", tierPayload([$this->s->id, $foreign->id], [1 => 120_000]))
        ->assertSessionHasErrors('variant_ids');

    $this->actingAs(priceAdmin(), 'admin')
        ->put("/admin/products/{$this->product->id}/group-prices", tierPayload([], [1 => 120_000]))
        ->assertSessionHasErrors('variant_ids');

    expect(storedTiers())->toBe([]);
});

it('is closed to admins without the reseller price permission (FSD §8)', function () {
    $orderAdmin = priceAdmin(AdminRole::OrderAdmin);

    $this->actingAs($orderAdmin, 'admin')->get("/admin/products/{$this->product->id}/group-prices")->assertForbidden();
    $this->actingAs($orderAdmin, 'admin')
        ->put("/admin/products/{$this->product->id}/group-prices", tierPayload([$this->s->id], [1 => 120_000]))
        ->assertForbidden();

    expect(storedTiers())->toBe([]);
});
