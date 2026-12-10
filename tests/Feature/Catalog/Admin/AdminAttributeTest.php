<?php

declare(strict_types=1);

use Modules\Catalog\Infrastructure\Models\Attribute;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Services\VariantGenerator;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\SharedKernel\Domain\ValueObjects\Money;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    $this->size = Attribute::factory()->create(['code' => 'size', 'name' => 'Ukuran', 'type' => 'select']);
    $this->color = Attribute::factory()->create(['code' => 'color', 'name' => 'Warna', 'type' => 'swatch']);
});

function attributeAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

it('lists attributes color first with their values in order and usage', function () {
    $l = AttributeValue::factory()->for($this->size)->create(['value' => 'L', 'label' => 'L', 'sort_order' => 2]);
    $s = AttributeValue::factory()->for($this->size)->create(['value' => 'S', 'label' => 'S', 'sort_order' => 1]);
    $black = AttributeValue::factory()->for($this->color)->create(['value' => 'HTM', 'label' => 'Hitam', 'hex_color' => '#000000']);
    app(VariantGenerator::class)->generate(
        Product::factory()->create(['code' => 'GMS-0001'])->id, [$s->id, $black->id], Money::of(100_000), 500,
    );

    $this->actingAs(attributeAdmin(), 'admin')
        ->get('/admin/attributes')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Admin/Attributes/Index')
            ->has('attributes', 2)
            ->where('attributes.0.code', 'color')
            ->where('attributes.0.values.0.hex_color', '#000000')
            ->where('attributes.0.values.0.variants_count', 1)
            ->where('attributes.1.code', 'size')
            ->where('attributes.1.values.0.id', $s->id)
            ->where('attributes.1.values.1.id', $l->id)
            ->where('attributes.1.values.1.variants_count', 0)
        );
});

it('adds a value, upper-casing the SKU code', function () {
    $this->actingAs(attributeAdmin(), 'admin')
        ->post("/admin/attributes/{$this->color->id}/values", [
            'value' => ' sge ', 'label' => 'Sage', 'hex_color' => '#9CAF88', 'sort_order' => 5,
        ])
        ->assertRedirect('/admin/attributes')
        ->assertSessionHas('flash.success', 'Warna Sage ditambahkan.');

    // ->value tidak bisa dipakai sebagai higher-order expectation: bentrok dengan Expectation::$value.
    $value = AttributeValue::sole();
    expect($value->getAttribute('value'))->toBe('SGE')
        ->and($value->only(['attribute_id', 'label', 'hex_color', 'sort_order']))
        ->toBe(['attribute_id' => $this->color->id, 'label' => 'Sage', 'hex_color' => '#9CAF88', 'sort_order' => 5]);
});

it('validates a new value', function (Closure $attribute, array $input, string $field) {
    AttributeValue::factory()->for($this->color)->create(['value' => 'HTM', 'label' => 'Hitam', 'hex_color' => '#000000']);

    $this->actingAs(attributeAdmin(), 'admin')
        ->post('/admin/attributes/'.$attribute($this)->id.'/values', [...['value' => 'NEW', 'label' => 'Baru', 'hex_color' => '#123456', 'sort_order' => 0], ...$input])
        ->assertSessionHasErrors($field);

    expect(AttributeValue::count())->toBe(1);
})->with([
    'code taken in the same attribute' => [fn ($t) => $t->color, ['value' => 'htm'], 'value'],
    'code with a dash' => [fn ($t) => $t->color, ['value' => 'NV-Y'], 'value'],
    'code too long' => [fn ($t) => $t->color, ['value' => str_repeat('A', 17)], 'value'],
    'label missing' => [fn ($t) => $t->color, ['label' => ''], 'label'],
    'swatch without colour' => [fn ($t) => $t->color, ['hex_color' => ''], 'hex_color'],
    'bad colour' => [fn ($t) => $t->color, ['hex_color' => 'red'], 'hex_color'],
    'negative order' => [fn ($t) => $t->size, ['sort_order' => -1], 'sort_order'],
]);

it('allows the same code in another attribute and no colour for sizes', function () {
    AttributeValue::factory()->for($this->color)->create(['value' => 'M', 'label' => 'Merah', 'hex_color' => '#FF0000']);

    $this->actingAs(attributeAdmin(), 'admin')
        ->post("/admin/attributes/{$this->size->id}/values", ['value' => 'M', 'label' => 'M', 'hex_color' => null, 'sort_order' => 0])
        ->assertSessionHasNoErrors();

    expect(AttributeValue::where('attribute_id', $this->size->id)->sole()->hex_color)->toBeNull();
});

it('updates label, colour and order but never the SKU code', function () {
    $value = AttributeValue::factory()->for($this->color)->create(['value' => 'NVY', 'label' => 'Navy', 'hex_color' => '#000080']);

    $this->actingAs(attributeAdmin(), 'admin')
        ->patch("/admin/attribute-values/{$value->id}", ['value' => 'NAV', 'label' => 'Biru Dongker', 'hex_color' => '#1B2A4A', 'sort_order' => 3])
        ->assertRedirect('/admin/attributes')
        ->assertSessionHas('flash.success', 'Biru Dongker disimpan.');

    $fresh = $value->fresh();
    expect($fresh?->getAttribute('value'))->toBe('NVY')
        ->and($fresh?->only(['label', 'hex_color', 'sort_order']))
        ->toBe(['label' => 'Biru Dongker', 'hex_color' => '#1B2A4A', 'sort_order' => 3]);
});

describe('delete', function () {
    it('deletes an unused value', function () {
        $value = AttributeValue::factory()->for($this->size)->create(['value' => 'XXXL', 'label' => 'XXXL']);

        $this->actingAs(attributeAdmin(), 'admin')
            ->delete("/admin/attribute-values/{$value->id}")
            ->assertRedirect('/admin/attributes')
            ->assertSessionHas('flash.success', 'XXXL dihapus.');

        expect(AttributeValue::count())->toBe(0);
    });

    it('keeps a value that variants use, because its code is part of their SKU', function () {
        $value = AttributeValue::factory()->for($this->size)->create(['value' => 'S', 'label' => 'S']);
        app(VariantGenerator::class)->generate(Product::factory()->create(['code' => 'GMS-0001'])->id, [$value->id], Money::of(100_000), 500);

        $this->actingAs(attributeAdmin(), 'admin')
            ->delete("/admin/attribute-values/{$value->id}")
            ->assertSessionHasErrors(['attribute_value' => 'S masih dipakai 1 varian, jadi tidak bisa dihapus.']);

        expect(AttributeValue::whereKey($value->id)->exists())->toBeTrue();
    });
});

it('is only for admins who manage the catalog (FSD §8)', function () {
    $value = AttributeValue::factory()->for($this->size)->create(['value' => 'S', 'label' => 'S']);
    $admin = attributeAdmin(AdminRole::OrderAdmin);

    $this->actingAs($admin, 'admin')->get('/admin/attributes')->assertForbidden();
    $this->actingAs($admin, 'admin')->post("/admin/attributes/{$this->size->id}/values", ['value' => 'M', 'label' => 'M', 'sort_order' => 0])->assertForbidden();
    $this->actingAs($admin, 'admin')->patch("/admin/attribute-values/{$value->id}", ['label' => 'x', 'sort_order' => 0])->assertForbidden();
    $this->actingAs($admin, 'admin')->delete("/admin/attribute-values/{$value->id}")->assertForbidden();

    expect(AttributeValue::count())->toBe(1);
});
