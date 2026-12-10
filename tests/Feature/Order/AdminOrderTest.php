<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Domain\Events\ShipmentAwbCreated;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;
use Modules\Shipping\Infrastructure\Models\Shipment;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Http::fake();
    // Resi otomatis ditahan agar test mengatur resi sendiri.
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

function orderStaff(AdminRole $role): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** Order dengan status $status; untuk paid/processing stok sudah dikurangi lewat state machine. */
function orderIn(OrderStatus $status): Order
{
    [, $order] = checkoutOneGamis(Customer::factory()->create(['name' => 'Siti Aminah']));
    $machine = app(OrderStateMachine::class);
    $path = match ($status) {
        OrderStatus::PendingPayment => [],
        OrderStatus::Paid => [OrderStatus::Paid],
        OrderStatus::Processing => [OrderStatus::Paid, OrderStatus::Processing],
        default => throw new LogicException('Status belum didukung helper ini.'),
    };
    $from = OrderStatus::PendingPayment;
    foreach ($path as $to) {
        $machine->transition($order->id, $from, $to, 'system', null);
        $from = $to;
    }

    return $order->refresh();
}

function setAwb(Order $order, string $awb = '0114541800009306'): void
{
    Shipment::where('order_id', $order->id)->update(['awb_number' => $awb, 'status' => 'awb_created']);
}

describe('access (FSD §8)', function () {
    it('sends guests to the admin login', function () {
        $this->get('/admin/orders')->assertRedirect('/admin/login');
    });

    it('lets order staff and warehouse staff see orders, but not the catalog admin (AC-09)', function (AdminRole $role, int $status) {
        $this->actingAs(orderStaff($role), 'admin')->get('/admin/orders')->assertStatus($status);
    })->with([
        'super admin' => [AdminRole::SuperAdmin, 200],
        'order admin' => [AdminRole::OrderAdmin, 200],
        'warehouse staff' => [AdminRole::WarehouseStaff, 200],
        'catalog admin' => [AdminRole::CatalogAdmin, 403],
    ]);

    it('keeps warehouse staff to viewing and handing over to JNE', function () {
        $order = orderIn(OrderStatus::Paid);
        $staff = orderStaff(AdminRole::WarehouseStaff);

        $this->actingAs($staff, 'admin')->post("/admin/orders/{$order->ulid}/process")->assertForbidden();
        $this->actingAs($staff, 'admin')->post("/admin/orders/{$order->ulid}/awb", ['awb_number' => '0114541800009306'])->assertForbidden();
        $this->actingAs($staff, 'admin')->post("/admin/orders/{$order->ulid}/cancel", ['reason' => 'x'])->assertForbidden();
        expect($order->refresh()->status)->toBe(OrderStatus::Paid);
    });
});

describe('order list', function () {
    it('filters by status, newest first, with recipient, total and AWB state', function () {
        $pending = orderIn(OrderStatus::PendingPayment);
        $this->travel(1)->minutes();
        $paid = orderIn(OrderStatus::Paid);
        Shipment::where('order_id', $paid->id)->update(['awb_error' => 'Resi JNE belum bisa dibuat.', 'awb_failed_at' => now()]);

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')->get('/admin/orders?status=paid')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Order/Admin/Orders/Index')
                ->where('filters', ['status' => 'paid', 'q' => ''])
                ->has('orders.data', 1)
                ->where('orders.data.0.ulid', $paid->ulid)
                ->where('orders.data.0.recipient', 'Siti Aminah')
                ->where('orders.data.0.grand_total', 162_000)
                ->where('orders.data.0.awb_number', null)
                ->where('orders.data.0.awb_failed', true)
                ->where('counts.paid', 1)
                ->where('counts.pending_payment', 1));

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')->get('/admin/orders')
            ->assertInertia(fn (Assert $page) => $page
                ->where('orders.data.0.ulid', $paid->ulid)
                ->where('orders.data.1.ulid', $pending->ulid));
    });

    it('lists orders whose AWB failed under their own tab', function () {
        orderIn(OrderStatus::Paid);
        $failed = orderIn(OrderStatus::Paid);
        Shipment::where('order_id', $failed->id)->update(['awb_error' => 'JNE menolak data resi: OLSHOP_DEST tidak valid', 'awb_failed_at' => now()]);

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')->get('/admin/orders?status=awb_failed')
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders.data', 1)
                ->where('orders.data.0.ulid', $failed->ulid)
                ->where('counts.awb_failed', 1));
    });

    it('finds an order by its number', function () {
        orderIn(OrderStatus::Paid);
        $wanted = orderIn(OrderStatus::Paid);

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')->get('/admin/orders?q='.urlencode(substr($wanted->order_number, -6)))
            ->assertInertia(fn (Assert $page) => $page->has('orders.data', 1)->where('orders.data.0.ulid', $wanted->ulid));
    });
});

describe('order detail', function () {
    it('shows items, buyer, address, shipment, history and the actions the admin may take', function () {
        $order = orderIn(OrderStatus::Paid);
        Shipment::where('order_id', $order->id)->update(['awb_error' => 'Resi JNE belum bisa dibuat.', 'awb_failed_at' => now()]);

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Order/Admin/Orders/Show')
                ->where('order.number', $order->order_number)
                ->where('order.customer', ['name' => 'Siti Aminah', 'email' => Customer::findOrFail($order->customer_id)->email])
                ->where('order.items.0.qty', 1)
                ->where('order.shipment.service_name', 'JNE Reguler')
                ->where('order.shipment.awb_error', 'Resi JNE belum bisa dibuat.')
                ->where('order.history.0.to_status', 'pending_payment')
                ->where('order.history.1.to_status', 'paid')
                ->where('order.history.1.actor', 'Sistem')
                ->where('actions', ['process' => true, 'manual_awb' => true, 'ship' => false, 'label' => false, 'hold' => false, 'complete' => false, 'cancel' => false]));
    });

    it('offers warehouse staff only the hand-over once the order is processed and has an AWB', function () {
        $order = orderIn(OrderStatus::Processing);
        setAwb($order);

        $this->actingAs(orderStaff(AdminRole::WarehouseStaff), 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('actions', ['process' => false, 'manual_awb' => false, 'ship' => true, 'label' => true, 'hold' => false, 'complete' => false, 'cancel' => false]));
    });

    it('answers 404 for an unknown order', function () {
        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')->get('/admin/orders/01jfzzzzzzzzzzzzzzzzzzzzzz')->assertNotFound();
    });
});

describe('processing and shipping (FSD §7)', function () {
    it('moves a paid order to processing and records the admin', function () {
        $order = orderIn(OrderStatus::Paid);
        $admin = orderStaff(AdminRole::OrderAdmin);

        $this->actingAs($admin, 'admin')->post("/admin/orders/{$order->ulid}/process")
            ->assertRedirect()->assertSessionHas('flash.success', "Pesanan {$order->order_number} sedang diproses.");

        expect($order->refresh()->status)->toBe(OrderStatus::Processing)
            ->and(OrderStatusHistory::where('order_id', $order->id)->latest('id')->first())
            ->actor_type->toBe('admin')->actor_id->toBe($admin->id);
    });

    it('explains when the order already moved on', function () {
        $order = orderIn(OrderStatus::PendingPayment);

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')->from("/admin/orders/{$order->ulid}")
            ->post("/admin/orders/{$order->ulid}/process")
            ->assertRedirect("/admin/orders/{$order->ulid}")
            ->assertSessionHasErrors(['order' => 'Status pesanan sudah berubah. Muat ulang halaman.']);
    });

    it('hands a processed order with an AWB over to JNE', function () {
        $order = orderIn(OrderStatus::Processing);
        setAwb($order);

        $this->actingAs(orderStaff(AdminRole::WarehouseStaff), 'admin')->post("/admin/orders/{$order->ulid}/ship")
            ->assertSessionHas('flash.success', "Pesanan {$order->order_number} ditandai sudah diserahkan ke JNE.");

        expect($order->refresh()->status)->toBe(OrderStatus::Shipped)
            ->and(Shipment::where('order_id', $order->id)->value('shipped_at'))->not->toBeNull();
    });

    it('refuses to hand over an order without an AWB', function () {
        $order = orderIn(OrderStatus::Processing);

        $this->actingAs(orderStaff(AdminRole::WarehouseStaff), 'admin')->post("/admin/orders/{$order->ulid}/ship")
            ->assertSessionHasErrors(['order' => 'Pesanan belum punya nomor resi.']);

        expect($order->refresh()->status)->toBe(OrderStatus::Processing);
    });
});

describe('manual AWB (fallback, AC-06)', function () {
    it('stores the AWB typed by the admin and clears the failure', function () {
        Event::fake([ShipmentAwbCreated::class]);
        $order = orderIn(OrderStatus::Paid);
        Shipment::where('order_id', $order->id)->update(['awb_error' => 'Resi JNE belum bisa dibuat.', 'awb_failed_at' => now()]);

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')
            ->post("/admin/orders/{$order->ulid}/awb", ['awb_number' => ' 0114541800009306 '])
            ->assertSessionHas('flash.success', 'Nomor resi disimpan.');

        expect(Shipment::where('order_id', $order->id)->sole())
            ->awb_number->toBe('0114541800009306')
            ->status->toBe('awb_created')
            ->awb_error->toBeNull()
            ->awb_failed_at->toBeNull();
        Event::assertDispatched(ShipmentAwbCreated::class, fn (ShipmentAwbCreated $e) => $e->orderId === $order->id);
    });

    it('validates the AWB number', function (string $awb, string $message) {
        $order = orderIn(OrderStatus::Paid);
        $other = orderIn(OrderStatus::Paid);
        setAwb($other, '0114541800000001');

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')
            ->post("/admin/orders/{$order->ulid}/awb", ['awb_number' => $awb])
            ->assertSessionHasErrors(['awb_number' => $message]);
    })->with([
        'empty' => ['', 'Nomor resi wajib diisi.'],
        'odd characters' => ['0114-5418', 'Nomor resi hanya huruf dan angka, 8–32 karakter.'],
        'used by another order' => ['0114541800000001', 'Nomor resi ini sudah dipakai pesanan lain.'],
    ]);

    it('does not replace an existing AWB or accept one for an unpaid order', function () {
        $paid = orderIn(OrderStatus::Paid);
        setAwb($paid);
        $pending = orderIn(OrderStatus::PendingPayment);
        $admin = orderStaff(AdminRole::OrderAdmin);

        $this->actingAs($admin, 'admin')->post("/admin/orders/{$paid->ulid}/awb", ['awb_number' => '0114541899999999'])
            ->assertSessionHasErrors(['order' => 'Pesanan ini sudah punya nomor resi.']);
        $this->actingAs($admin, 'admin')->post("/admin/orders/{$pending->ulid}/awb", ['awb_number' => '0114541899999999'])
            ->assertSessionHasErrors(['order' => 'Resi hanya untuk pesanan yang sudah dibayar dan belum dikirim.']);

        expect(Shipment::where('order_id', $paid->id)->value('awb_number'))->toBe('0114541800009306');
    });
});

describe('cancelling', function () {
    it('cancels an unpaid order with a reason and releases its stock', function () {
        $order = orderIn(OrderStatus::PendingPayment);
        $variantId = $order->items()->value('variant_id');

        $this->actingAs(orderStaff(AdminRole::OrderAdmin), 'admin')
            ->post("/admin/orders/{$order->ulid}/cancel", ['reason' => 'Pembeli minta batal lewat WhatsApp'])
            ->assertSessionHas('flash.success', "Pesanan {$order->order_number} dibatalkan.");

        expect($order->refresh())
            ->status->toBe(OrderStatus::Cancelled)
            ->cancel_reason->toBe('Pembeli minta batal lewat WhatsApp')
            ->and(InventoryStock::where('variant_id', $variantId)->value('reserved'))->toBe(0);
    });

    it('needs a reason and refuses paid orders for now (refund comes later)', function () {
        $pending = orderIn(OrderStatus::PendingPayment);
        $paid = orderIn(OrderStatus::Paid);
        $admin = orderStaff(AdminRole::OrderAdmin);

        $this->actingAs($admin, 'admin')->post("/admin/orders/{$pending->ulid}/cancel", ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Alasan pembatalan wajib diisi.']);
        $this->actingAs($admin, 'admin')->post("/admin/orders/{$paid->ulid}/cancel", ['reason' => 'Stok rusak'])
            ->assertSessionHasErrors(['order' => 'Pesanan yang sudah dibayar belum bisa dibatalkan dari panel (perlu refund).']);

        expect($paid->refresh()->status)->toBe(OrderStatus::Paid);
    });
});
