<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Order\Infrastructure\Models\OrderComplaint;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;
use Modules\Shipping\Infrastructure\Models\Shipment;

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

describe('admin dashboard (FSD §8)', function () {
    it('shows what was sold today and yesterday, in WIB', function () {
        paidOrder('2026-12-08 16:00:00'); // 8 Des
        paidOrder('2026-12-09 02:00:00'); // 9 Des
        paidOrder('2026-12-09 17:30:00', qty: 2); // 10 Des 00.30 WIB
        paidOrder('2026-12-10 02:00:00');

        $this->actingAs(reportAdmin(), 'admin')->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Report/Dashboard')
            ->where('sales', ['today' => ['orders' => 2, 'net' => 450_000], 'yesterday' => ['orders' => 1, 'net' => 150_000]]));
    });

    it('counts the orders that need work', function () {
        paidOrder('2026-12-10 01:00:00');
        $failed = paidOrder('2026-12-10 02:00:00');
        Shipment::where('order_id', $failed->id)->update(['awb_failed_at' => now()]);
        OrderComplaint::query()->forceCreate(['order_id' => $failed->id, 'customer_id' => $failed->customer_id, 'category' => 'damaged', 'description' => 'Sobek', 'created_at' => now()]);

        $this->actingAs(reportAdmin(), 'admin')->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->where('orders', ['to_process' => 2, 'awb_failed' => 1, 'complaints' => 1, 'delivery_failed' => 0]));
    });

    it('lists the stock that runs out first', function () {
        $fine = sellableVariant(available: 20);
        $low = sellableVariant(available: 2, product: ['name' => 'Gamis Katun']);
        $out = sellableVariant(available: 0, product: ['name' => 'Tas Kulit']);

        $this->actingAs(reportAdmin(), 'admin')->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->where('stock.low', 1)
            ->where('stock.out', 1)
            ->has('stock.items', 2)
            ->where('stock.items.0.variant_id', $out->id)
            ->where('stock.items.0.available', 0)
            ->where('stock.items.1.variant_id', $low->id)
            ->where('stock.items.1.product_name', 'Gamis Katun')
            ->where('stock.items.1.available', 2));
        expect(InventoryStock::count())->toBe(3)->and($fine->exists)->toBeTrue();
    });

    it('shows each role only what it may see', function (AdminRole $role, bool $sales, bool $orders, bool $stock) {
        $this->actingAs(reportAdmin($role), 'admin')->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('sales', fn ($value) => ($value !== null) === $sales)
            ->where('orders', fn ($value) => ($value !== null) === $orders)
            ->where('stock', fn ($value) => ($value !== null) === $stock));
    })->with([
        'super admin' => [AdminRole::SuperAdmin, true, true, true],
        'order admin' => [AdminRole::OrderAdmin, true, true, false],
        'warehouse' => [AdminRole::WarehouseStaff, false, true, true],
        'catalog admin' => [AdminRole::CatalogAdmin, false, false, false],
    ]);
});
