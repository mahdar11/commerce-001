<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Sleep::fake();
    // 10 Desember 2026 pukul 10.00 WIB.
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

function salesReport(string $query = 'from=2026-12-01&to=2026-12-10'): TestResponse
{
    return test()->actingAs(reportAdmin(), 'admin')->get("/admin/reports/sales?{$query}");
}

/** @return list<list<string>> baris CSV, termasuk judul kolom */
function salesCsv(string $query = 'from=2026-12-01&to=2026-12-10'): array
{
    $content = test()->actingAs(reportAdmin(), 'admin')->get("/admin/reports/sales/export?{$query}")->assertOk()->streamedContent();

    return array_map(fn (string $line) => str_getcsv($line, ';', '"', ''), explode("\n", trim(str_replace("\u{FEFF}", '', $content))));
}

describe('access (FSD §8)', function () {
    it('lets the super admin and the order admin see the report', function (AdminRole $role, int $page, int $export) {
        $this->actingAs(reportAdmin($role), 'admin')->get('/admin/reports/sales')->assertStatus($page);
        $this->actingAs(reportAdmin($role), 'admin')->get('/admin/reports/sales/export')->assertStatus($export);
    })->with([
        'super admin' => [AdminRole::SuperAdmin, 200, 200],
        'order admin, view only' => [AdminRole::OrderAdmin, 200, 403],
        'catalog admin' => [AdminRole::CatalogAdmin, 403, 403],
        'warehouse' => [AdminRole::WarehouseStaff, 403, 403],
    ]);

    it('only offers the export to those allowed', function () {
        $this->actingAs(reportAdmin(AdminRole::OrderAdmin), 'admin')->get('/admin/reports/sales')->assertInertia(fn (Assert $page) => $page->where('can_export', false));
        $this->actingAs(reportAdmin(), 'admin')->get('/admin/reports/sales')->assertInertia(fn (Assert $page) => $page->where('can_export', true));
    });
});

describe('sales totals (FR-17)', function () {
    it('adds up paid orders, with the discount taken off and shipping apart', function () {
        voucher(); // HEMAT20: potongan Rp20.000
        paidOrder('2026-12-05 03:00:00', qty: 2); // 300.000 + ongkir 24.000
        paidOrder('2026-12-06 03:00:00', voucher: 'HEMAT20'); // 150.000 − 20.000 + 12.000

        salesReport()->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Report/Admin/Sales')
            ->where('totals', ['orders' => 2, 'units' => 3, 'goods' => 450_000, 'discount' => 20_000, 'net' => 430_000, 'shipping' => 36_000, 'received' => 466_000]));
    });

    it('counts only money that stayed: not unpaid, expired or cancelled orders', function () {
        checkoutOneGamis(); // menunggu bayar
        Order::query()->update(['created_at' => '2026-12-05 03:00:00']);
        $cancelled = paidOrder('2026-12-05 03:00:00');
        Order::whereKey($cancelled->id)->update(['status' => 'cancelled']);

        salesReport()->assertInertia(fn (Assert $page) => $page->where('totals.orders', 0)->where('totals.net', 0));
    });

    it('goes by the payment date in WIB, both ends included', function () {
        paidOrder('2026-11-30 16:59:59'); // 30 Nov 23.59.59 WIB: di luar
        paidOrder('2026-11-30 17:00:00'); // 1 Des 00.00 WIB
        paidOrder('2026-12-10 02:00:00', placedAt: '2026-12-10 01:30:00');
        paidOrder('2026-12-10 17:00:00'); // 11 Des 00.00 WIB: di luar

        salesReport()->assertInertia(fn (Assert $page) => $page->where('totals.orders', 2));
    });

    it('shows the last 30 days unless told otherwise', function () {
        paidOrder('2026-11-11 03:00:00');
        paidOrder('2026-11-10 03:00:00'); // hari ke-31

        salesReport('')->assertInertia(fn (Assert $page) => $page
            ->where('period', ['from' => '2026-11-11', 'to' => '2026-12-10'])
            ->where('totals.orders', 1));
    });

    it('refuses odd periods', function (string $query, string $field) {
        salesReport($query)->assertSessionHasErrors($field);
        $this->actingAs(reportAdmin(), 'admin')->get("/admin/reports/sales/export?{$query}")->assertSessionHasErrors($field);
    })->with([
        'not a date' => ['from=kemarin&to=2026-12-10', 'from'],
        'ends before it starts' => ['from=2026-12-10&to=2026-12-09', 'to'],
        'more than a year' => ['from=2025-12-01&to=2026-12-10', 'to'],
        'one end only' => ['from=2026-12-01', 'to'],
    ]);
});

describe('sales over time', function () {
    it('gives every day of the period, also the quiet ones', function () {
        paidOrder('2026-12-08 17:30:00'); // 9 Des WIB

        salesReport('from=2026-12-08&to=2026-12-10')->assertInertia(fn (Assert $page) => $page
            ->where('bucket', 'day')
            ->where('series', [
                ['date' => '2026-12-08', 'orders' => 0, 'net' => 0],
                ['date' => '2026-12-09', 'orders' => 1, 'net' => 150_000],
                ['date' => '2026-12-10', 'orders' => 0, 'net' => 0],
            ]));
    });

    it('groups long periods per month', function () {
        paidOrder('2026-10-05 03:00:00');
        paidOrder('2026-12-05 03:00:00');
        paidOrder('2026-12-06 03:00:00');

        salesReport('from=2026-10-01&to=2026-12-10')->assertInertia(fn (Assert $page) => $page
            ->where('bucket', 'month')
            ->where('series', [
                ['date' => '2026-10-01', 'orders' => 1, 'net' => 150_000],
                ['date' => '2026-11-01', 'orders' => 0, 'net' => 0],
                ['date' => '2026-12-01', 'orders' => 2, 'net' => 300_000],
            ]));
    });
});

it('ranks products by units, sizes and colours together', function () {
    $gamis = sellableVariant(price: 100_000, product: ['name' => 'Gamis Katun']);
    $gamisM = ProductVariant::factory()->for(Product::findOrFail($gamis->product_id))->create(['price' => 110_000, 'weight_g' => 500, 'status' => 'active']);
    InventoryStock::create(['variant_id' => $gamisM->id, 'on_hand' => 20, 'reserved' => 0]);
    $tas = sellableVariant(price: 500_000, product: ['name' => 'Tas Kulit']);
    paidOrder('2026-12-05 03:00:00', 2, $gamis);
    paidOrder('2026-12-05 04:00:00', 1, $gamisM);
    paidOrder('2026-12-05 05:00:00', 2, $tas);

    salesReport()->assertInertia(fn (Assert $page) => $page->where('top_products', [
        ['product_id' => $gamis->product_id, 'name' => 'Gamis Katun', 'units' => 3, 'revenue' => 310_000],
        ['product_id' => $tas->product_id, 'name' => 'Tas Kulit', 'units' => 2, 'revenue' => 1_000_000],
    ]));
});

describe('CSV export (FR-17)', function () {
    it('lists one paid order per row, oldest first, ready for Excel', function () {
        voucher();
        $second = paidOrder('2026-12-06 03:00:00', qty: 2, voucher: 'HEMAT20');
        $first = paidOrder('2026-12-05 17:30:00');

        expect(salesCsv())->toBe([
            ['Nomor pesanan', 'Dibayar (WIB)', 'Status', 'Jumlah barang', 'Harga barang', 'Diskon', 'Kode voucher', 'Ongkir', 'Asuransi', 'Total'],
            [$first->order_number, '2026-12-06 00:30', 'Dibayar', '1', '150000', '0', '', '12000', '0', '162000'],
            [$second->order_number, '2026-12-06 10:00', 'Dibayar', '2', '300000', '20000', 'HEMAT20', '24000', '0', '304000'],
        ]);
    });

    it('downloads as a file named after the period', function () {
        $response = $this->actingAs(reportAdmin(), 'admin')->get('/admin/reports/sales/export?from=2026-12-01&to=2026-12-10');

        expect($response->headers->get('Content-Disposition'))->toBe('attachment; filename=penjualan-2026-12-01-sd-2026-12-10.csv')
            ->and($response->headers->get('Content-Type'))->toBe('text/csv; charset=UTF-8')
            ->and($response->streamedContent())->toStartWith("\u{FEFF}");
    });

    it('keeps buyer names, phones and addresses out of the file (T12)', function () {
        paidOrder('2026-12-05 03:00:00');
        $content = $this->actingAs(reportAdmin(), 'admin')->get('/admin/reports/sales/export?from=2026-12-01&to=2026-12-10')->streamedContent();

        expect($content)->not->toContain('Siti Aminah')->not->toContain('081234567890')->not->toContain('Melawai');
    });
});
