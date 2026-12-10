<?php

declare(strict_types=1);

use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\SizeChart;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
});

function sizeChartAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** @return array<string, mixed> */
function validSizeChartInput(array $overrides = []): array
{
    return [
        'name' => 'Gamis dewasa',
        'columns' => ['Ukuran', 'Lingkar dada', 'Panjang'],
        'rows' => [['S', '96', '135'], ['M', '100-104', '138']],
        ...$overrides,
    ];
}

it('lists size charts with how many products use them', function () {
    $kemeja = SizeChart::factory()->create(['name' => 'Kemeja pria']);
    $gamis = SizeChart::factory()->create(['name' => 'Gamis dewasa']);
    Product::factory()->count(2)->create(['size_chart_id' => $kemeja->id]);

    $this->actingAs(sizeChartAdmin(), 'admin')
        ->get('/admin/size-charts')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Admin/SizeCharts/Index')
            ->has('sizeCharts', 2)
            ->where('sizeCharts.0.id', $gamis->id)
            ->where('sizeCharts.0.columns', ['Ukuran', 'Lingkar dada', 'Panjang'])
            ->where('sizeCharts.0.sizes', ['S', 'M', 'L'])
            ->where('sizeCharts.1.id', $kemeja->id)
            ->where('sizeCharts.1.products_count', 2)
        );
});

it('creates a size chart in cm (FR-06)', function () {
    $this->actingAs(sizeChartAdmin(), 'admin')
        ->post('/admin/size-charts', validSizeChartInput(['columns' => [' Ukuran ', 'Lingkar dada', 'Panjang']]))
        ->assertRedirect('/admin/size-charts')
        ->assertSessionHas('flash.success', 'Size chart Gamis dewasa disimpan.');

    $chart = SizeChart::sole();
    expect($chart->unit)->toBe('cm')
        ->and($chart->table()->columns)->toBe(['Ukuran', 'Lingkar dada', 'Panjang'])
        ->and($chart->table()->rows)->toBe([['S', '96', '135'], ['M', '100-104', '138']]);
});

it('validates the size chart form', function (Closure $input, string $field) {
    SizeChart::factory()->create(['name' => 'Sepatu']);

    $this->actingAs(sizeChartAdmin(), 'admin')
        ->post('/admin/size-charts', $input())
        ->assertSessionHasErrors($field);

    expect(SizeChart::count())->toBe(1);
})->with([
    'name missing' => [fn () => validSizeChartInput(['name' => '']), 'name'],
    'name taken' => [fn () => validSizeChartInput(['name' => 'sepatu']), 'name'],
    'only the size column' => [fn () => validSizeChartInput(['columns' => ['Ukuran'], 'rows' => [['S']]]), 'columns'],
    'empty column name' => [fn () => validSizeChartInput(['columns' => ['Ukuran', '', 'Panjang']]), 'columns.1'],
    'empty cell' => [fn () => validSizeChartInput(['rows' => [['S', '96', '']]]), 'rows.0.2'],
    'cell too long' => [fn () => validSizeChartInput(['rows' => [['S', str_repeat('9', 21), '135']]]), 'rows.0.1'],
    'no rows' => [fn () => validSizeChartInput(['rows' => []]), 'rows'],
    'too many rows' => [fn () => validSizeChartInput(['rows' => array_map(fn ($i) => ["U{$i}", '1', '2'], range(1, 31))]), 'rows'],
]);

it('explains a table with the wrong shape', function (array $override, string $message) {
    $this->actingAs(sizeChartAdmin(), 'admin')
        ->post('/admin/size-charts', validSizeChartInput($override))
        ->assertSessionHasErrors(['table' => $message]);

    expect(SizeChart::count())->toBe(0);
})->with([
    'row too short' => [['rows' => [['S', '96']]], 'Baris 1 harus berisi 3 sel.'],
    'duplicate size' => [['rows' => [['S', '96', '135'], ['s', '100', '138']]], 'Label ukuran tidak boleh ganda.'],
    'duplicate column' => [['columns' => ['Ukuran', 'Panjang', 'panjang']], 'Nama kolom tidak boleh ganda.'],
]);

it('updates a size chart and shows it on the edit page', function () {
    $chart = SizeChart::factory()->create(['name' => 'Gamis dewasa']);
    Product::factory()->create(['size_chart_id' => $chart->id]);

    $this->actingAs(sizeChartAdmin(), 'admin')
        ->get("/admin/size-charts/{$chart->id}/edit")
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Admin/SizeCharts/Edit')
            ->where('sizeChart.id', $chart->id)
            ->where('sizeChart.rows', [['S', '96', '68'], ['M', '100', '70'], ['L', '104', '72']])
            ->where('sizeChart.products_count', 1)
        );

    $this->actingAs(sizeChartAdmin(), 'admin')
        ->put("/admin/size-charts/{$chart->id}", validSizeChartInput([
            'name' => 'Gamis dewasa',
            'columns' => ['Ukuran', 'Lingkar dada', 'Panjang', 'Lingkar lengan'],
            'rows' => [['S', '96', '135', '30'], ['M', '100', '138', '32']],
        ]))
        ->assertRedirect('/admin/size-charts')
        ->assertSessionHasNoErrors();

    expect($chart->fresh()->table()->columns)->toBe(['Ukuran', 'Lingkar dada', 'Panjang', 'Lingkar lengan']);
});

describe('delete', function () {
    it('deletes an unused size chart', function () {
        $chart = SizeChart::factory()->create(['name' => 'Sandal']);

        $this->actingAs(sizeChartAdmin(), 'admin')
            ->delete("/admin/size-charts/{$chart->id}")
            ->assertRedirect('/admin/size-charts')
            ->assertSessionHas('flash.success', 'Size chart Sandal dihapus.');

        expect(SizeChart::count())->toBe(0);
    });

    it('keeps a size chart that products still use', function (bool $archived) {
        $chart = SizeChart::factory()->create();
        $product = Product::factory()->create(['size_chart_id' => $chart->id]);
        if ($archived) {
            $product->delete();
        }

        $this->actingAs(sizeChartAdmin(), 'admin')
            ->delete("/admin/size-charts/{$chart->id}")
            ->assertSessionHasErrors(['size_chart' => 'Size chart masih dipakai 1 produk. Ganti size chart produknya dulu.']);

        expect(SizeChart::whereKey($chart->id)->exists())->toBeTrue();
    })->with(['active product' => false, 'archived product' => true]);
});

it('is only for admins who manage the catalog (FSD §8)', function () {
    $chart = SizeChart::factory()->create();
    $admin = sizeChartAdmin(AdminRole::OrderAdmin);

    $this->actingAs($admin, 'admin')->get('/admin/size-charts')->assertForbidden();
    $this->actingAs($admin, 'admin')->post('/admin/size-charts', validSizeChartInput())->assertForbidden();
    $this->actingAs($admin, 'admin')->put("/admin/size-charts/{$chart->id}", validSizeChartInput())->assertForbidden();
    $this->actingAs($admin, 'admin')->delete("/admin/size-charts/{$chart->id}")->assertForbidden();

    expect(SizeChart::count())->toBe(1);
});
