<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Carbon::setTestNow('2026-12-11 03:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function stockStaff(AdminRole $role = AdminRole::WarehouseStaff): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** Varian dengan stok fisik $onHand, $reserved di antaranya ditahan pesanan. */
function stockedVariant(string $sku, string $productName, int $onHand, int $reserved = 0): ProductVariant
{
    $variant = ProductVariant::factory()
        ->for(Product::factory()->create(['name' => $productName]))
        ->create(['sku' => $sku, 'status' => 'active']);
    InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => $onHand, 'reserved' => $reserved]);

    return $variant;
}

describe('access (FSD §8: penyesuaian stok = Super Admin dan Staf Gudang)', function () {
    it('lets warehouse staff and super admins in, and keeps other roles out', function (AdminRole $role, int $status) {
        $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 5);
        $admin = stockStaff($role);

        $this->actingAs($admin, 'admin')->get('/admin/inventory')->assertStatus($status);
        $this->actingAs($admin, 'admin')->post("/admin/inventory/{$variant->id}/receive", ['qty' => 5])->assertStatus($status === 200 ? 302 : 403);
    })->with([
        'warehouse staff' => [AdminRole::WarehouseStaff, 200],
        'super admin' => [AdminRole::SuperAdmin, 200],
        'catalog admin' => [AdminRole::CatalogAdmin, 403],
        'order admin' => [AdminRole::OrderAdmin, 403],
    ]);

    it('sends guests to the admin login', function () {
        $this->get('/admin/inventory')->assertRedirect('/admin/login');
    });
});

describe('stock list', function () {
    it('shows product, variant, physical, reserved and available stock, newest variants first', function () {
        stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 10, 2);
        stockedVariant('KMJ-0001-NVY-L', 'Kemeja Flanel', 0);

        $this->actingAs(stockStaff(), 'admin')->get('/admin/inventory')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Inventory/Admin/Stock/Index')
                ->has('stocks.data', 2)
                ->where('stocks.data.0.sku', 'KMJ-0001-NVY-L')
                ->where('stocks.data.1', fn ($row) => $row['product_name'] === 'Gamis Katun'
                    && $row['on_hand'] === 10 && $row['reserved'] === 2 && $row['available'] === 8 && $row['state'] === 'ok')
                ->where('counts', ['all' => 2, 'low' => 0, 'out' => 1]));
    });

    it('filters low and sold-out stock, lowest first', function () {
        stockedVariant('A-1', 'Produk A', 10);
        stockedVariant('B-1', 'Produk B', 3);
        stockedVariant('C-1', 'Produk C', 5, 4);
        stockedVariant('D-1', 'Produk D', 2, 2);

        $staff = stockStaff();
        $this->actingAs($staff, 'admin')->get('/admin/inventory?filter=low')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stocks.data', fn ($rows) => collect($rows)->pluck('sku')->all() === ['C-1', 'B-1'])
                ->where('counts', ['all' => 4, 'low' => 2, 'out' => 1]));
        $this->actingAs($staff, 'admin')->get('/admin/inventory?filter=out')
            ->assertInertia(fn (Assert $page) => $page->where('stocks.data.0.sku', 'D-1')->has('stocks.data', 1));
    });

    it('finds variants by SKU or product name', function () {
        stockedVariant('GMS-0001-HTM-M', 'Gamis Katun Nadia', 5);
        stockedVariant('KMJ-0001-NVY-L', 'Kemeja Flanel', 5);

        $staff = stockStaff();
        $this->actingAs($staff, 'admin')->get('/admin/inventory?q=gms-0001')
            ->assertInertia(fn (Assert $page) => $page->has('stocks.data', 1)->where('stocks.data.0.sku', 'GMS-0001-HTM-M'));
        $this->actingAs($staff, 'admin')->get('/admin/inventory?q=flanel')
            ->assertInertia(fn (Assert $page) => $page->has('stocks.data', 1)->where('stocks.data.0.sku', 'KMJ-0001-NVY-L'));
        $this->actingAs($staff, 'admin')->get('/admin/inventory?q=%25')
            ->assertInertia(fn (Assert $page) => $page->has('stocks.data', 0));
    });
});

describe('receiving stock', function () {
    it('adds the delivered quantity and records who did it in the ledger', function () {
        $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 4, 1);
        $staff = stockStaff();

        $this->actingAs($staff, 'admin')
            ->from("/admin/inventory/{$variant->id}")
            ->post("/admin/inventory/{$variant->id}/receive", ['qty' => 20, 'note' => 'Kiriman konveksi'])
            ->assertRedirect("/admin/inventory/{$variant->id}")
            ->assertSessionHas('flash.success', 'Stok GMS-0001-HTM-M bertambah 20. Stok fisik sekarang 24.');

        expect(InventoryStock::find($variant->id)->only(['on_hand', 'reserved']))->toBe(['on_hand' => 24, 'reserved' => 1])
            ->and(StockMovement::where('variant_id', $variant->id)->sole()->only(['type', 'qty', 'note', 'reference_type', 'reference_id']))
            ->toBe(['type' => 'in', 'qty' => 20, 'note' => 'Kiriman konveksi', 'reference_type' => 'admin_user', 'reference_id' => $staff->id]);
    });

    it('rejects a quantity that is not a positive whole number', function (mixed $qty) {
        $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 4);

        $this->actingAs(stockStaff(), 'admin')
            ->post("/admin/inventory/{$variant->id}/receive", ['qty' => $qty])
            ->assertSessionHasErrors('qty');
        expect(InventoryStock::find($variant->id)->on_hand)->toBe(4);
    })->with([0, -5, 'abc', 1.5, 100_001]);

    it('answers 404 for a variant that has no stock row', function () {
        $this->actingAs(stockStaff(), 'admin')->post('/admin/inventory/999999/receive', ['qty' => 1])->assertNotFound();
    });
});

describe('stock count (stock opname)', function () {
    it('sets physical stock to the counted number and records the difference with the reason', function () {
        $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 10, 2);

        $this->actingAs(stockStaff(), 'admin')
            ->post("/admin/inventory/{$variant->id}/adjust", ['counted' => 7, 'expected_on_hand' => 10, 'reason' => 'Stock opname Desember: 3 cacat'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('flash.success', 'Stok fisik GMS-0001-HTM-M disesuaikan dari 10 menjadi 7 (−3).');

        expect(InventoryStock::find($variant->id)->only(['on_hand', 'reserved']))->toBe(['on_hand' => 7, 'reserved' => 2])
            ->and(StockMovement::where('variant_id', $variant->id)->sole()->only(['type', 'qty', 'note']))
            ->toBe(['type' => 'adjust', 'qty' => -3, 'note' => 'Stock opname Desember: 3 cacat']);
    });

    it('requires a reason', function () {
        $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 10);

        $this->actingAs(stockStaff(), 'admin')
            ->post("/admin/inventory/{$variant->id}/adjust", ['counted' => 7, 'expected_on_hand' => 10, 'reason' => '  '])
            ->assertSessionHasErrors('reason');
    });

    it('refuses to go below what is held for unpaid orders', function () {
        $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 10, 4);

        $this->actingAs(stockStaff(), 'admin')
            ->post("/admin/inventory/{$variant->id}/adjust", ['counted' => 3, 'expected_on_hand' => 10, 'reason' => 'Hilang'])
            ->assertSessionHasErrors(['counted' => '4 pcs sedang ditahan untuk pesanan yang menunggu pembayaran. Stok fisik tidak boleh kurang dari 4.']);
        expect(InventoryStock::find($variant->id)->on_hand)->toBe(10)
            ->and(StockMovement::count())->toBe(0);
    });

    it('refuses when stock changed after the page was opened, so a count is never applied to the wrong number', function () {
        $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 8);

        $this->actingAs(stockStaff(), 'admin')
            ->post("/admin/inventory/{$variant->id}/adjust", ['counted' => 7, 'expected_on_hand' => 10, 'reason' => 'Opname'])
            ->assertSessionHasErrors(['counted' => 'Stok fisik berubah menjadi 8 sejak halaman dibuka. Periksa lagi lalu simpan ulang.']);
        expect(InventoryStock::find($variant->id)->on_hand)->toBe(8);
    });

    it('does nothing when the count matches', function () {
        $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 10);

        $this->actingAs(stockStaff(), 'admin')
            ->post("/admin/inventory/{$variant->id}/adjust", ['counted' => 10, 'expected_on_hand' => 10, 'reason' => 'Opname'])
            ->assertSessionHasErrors(['counted' => 'Jumlah hitungan sama dengan stok fisik; tidak ada yang diubah.']);
        expect(StockMovement::count())->toBe(0);
    });
});

it('shows a variant with its stock and its ledger history, newest first', function () {
    $variant = stockedVariant('GMS-0001-HTM-M', 'Gamis Katun', 0);
    $staff = stockStaff();
    $this->actingAs($staff, 'admin')->post("/admin/inventory/{$variant->id}/receive", ['qty' => 10, 'note' => 'Barang masuk']);
    Carbon::setTestNow('2026-12-11 04:00:00');
    $this->flushSession(); // masuk lagi: sesi admin berakhir setelah 30 menit diam
    $this->actingAs($staff, 'admin')->post("/admin/inventory/{$variant->id}/adjust", ['counted' => 9, 'expected_on_hand' => 10, 'reason' => 'Cacat jahit']);

    $this->actingAs($staff, 'admin')->get("/admin/inventory/{$variant->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Inventory/Admin/Stock/Show')
            ->where('stock', fn ($stock) => $stock['sku'] === 'GMS-0001-HTM-M' && $stock['product_name'] === 'Gamis Katun'
                && $stock['on_hand'] === 9 && $stock['available'] === 9)
            ->where('movements.0', fn ($m) => $m['type_label'] === 'Penyesuaian' && $m['qty'] === -1 && $m['note'] === 'Cacat jahit'
                && $m['actor'] === $staff->name && $m['created_at'] === '2026-12-11T04:00:00+00:00')
            ->where('movements.1.type_label', 'Barang masuk'));
});
