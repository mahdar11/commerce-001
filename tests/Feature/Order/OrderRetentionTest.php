<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Payment\Infrastructure\Models\Payment;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'shipping.labels.disk' => 'labels-test',
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Storage::fake('labels-test');
    Http::fake();
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

/** Pesanan selesai yang sudah dibayar; akun pembelinya lalu dihapus (masa tunggunya sudah lewat). */
function archivedOrder(): Order
{
    $order = deliveredOrder();
    Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Completed->value, 'notes' => 'Titip ke Bu Ani']);
    deleteBuyerOf($order);

    return $order->refresh();
}

function deleteBuyerOf(Order $order): void
{
    Customer::whereKey($order->customer_id)->update(['deletion_scheduled_at' => now()]);
    test()->artisan('customers:delete-scheduled')->assertSuccessful();
    auth('web')->logout();
}

function retentionAdmin(AdminRole $role = AdminRole::SuperAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

describe('orders of a deleted account (NFR-10)', function () {
    it('are archived: gone from the daily lists, counts, and search of every admin', function (AdminRole $role) {
        $order = archivedOrder();
        expect($order->archived_at)->not->toBeNull()
            ->and($order->shipping_address['recipient_name'])->toBe('Siti Aminah');

        foreach (['/admin/orders', '/admin/orders?status=completed', '/admin/orders?q=Siti'] as $url) {
            $this->actingAs(retentionAdmin($role), 'admin')->get($url)
                ->assertInertia(fn (Assert $page) => $page->has('orders.data', 0)->where('counts.completed', 0));
        }
    })->with([AdminRole::SuperAdmin, AdminRole::OrderAdmin, AdminRole::WarehouseStaff]);

    it('can be opened by the super admin only (T10)', function (AdminRole $role, bool $allowed) {
        $order = archivedOrder();
        $this->actingAs(retentionAdmin($role), 'admin');

        $this->get('/admin/orders')->assertInertia(fn (Assert $page) => $page->where('can_view_archive', $allowed));
        if (! $allowed) {
            $this->get('/admin/orders?status=archived')->assertForbidden();
            $this->get("/admin/orders/{$order->ulid}")->assertNotFound();

            return;
        }
        $this->get('/admin/orders?status=archived')
            ->assertInertia(fn (Assert $page) => $page->has('orders.data', 1)->where('orders.data.0.number', $order->order_number));
        $this->get("/admin/orders/{$order->ulid}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.customer', null)
                ->where('order.archive', ['erase_on' => '2037-01-01', 'erased' => false]));
    })->with([
        'super admin' => [AdminRole::SuperAdmin, true],
        'order admin' => [AdminRole::OrderAdmin, false],
        'warehouse' => [AdminRole::WarehouseStaff, false],
    ]);

    it('cannot have their labels printed any more', function () {
        $order = archivedOrder();

        $this->actingAs(retentionAdmin(AdminRole::WarehouseStaff), 'admin');
        $this->get("/admin/orders/{$order->ulid}/label")->assertNotFound();
        $this->post('/admin/orders/labels', ['orders' => [$order->ulid]])->assertSessionHasErrors('orders.0');
    });

    it('still count in the sales report', function () {
        archivedOrder();

        $this->actingAs(retentionAdmin(), 'admin')->get('/admin/reports/sales')
            ->assertInertia(fn (Assert $page) => $page->where('totals.orders', 1));
    });

    it('leave the orders of other buyers alone', function () {
        $order = deliveredOrder();
        $other = archivedOrderOfSomeoneElse();

        expect($order->refresh()->archived_at)->toBeNull()
            ->and($other->archived_at)->not->toBeNull();
        $this->actingAs(retentionAdmin(), 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('order.archive', null));
    });

    it('lose the personal data at once when they were never paid', function () {
        [$customer, $order] = checkoutOneGamis(Customer::factory()->create());
        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Expired->value]);
        deleteBuyerOf($order);

        expect($order->refresh()->personal_data_erased_at)->not->toBeNull()
            ->and(json_encode($order->shipping_address))->not->toContain('Siti')->not->toContain('0812');
    });
});

function archivedOrderOfSomeoneElse(): Order
{
    $paid = paidOrder('2026-12-10 03:00:00');
    Order::query()->whereKey($paid->id)->update(['status' => OrderStatus::Completed->value]);
    deleteBuyerOf($paid);

    return $paid->refresh();
}

describe('erasing the personal data after ten years', function () {
    it('keeps it until the end of the tenth year, then erases it everywhere', function () {
        $order = deliveredOrder();
        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Completed->value, 'notes' => 'Titip ke Bu Ani', 'cancel_reason' => 'x']);
        OrderComplaint::query()->create(['order_id' => $order->id, 'customer_id' => $order->customer_id, 'category' => 'damaged', 'description' => 'Hubungi Siti di 0812'])
            ->forceFill(['resolved_at' => now(), 'resolution_note' => 'Siti sudah ditelepon'])->save();
        DB::table('order_status_histories')->where('order_id', $order->id)->limit(1)->update(['reason' => 'Permintaan Siti']);
        Storage::disk('labels-test')->put('labels/a.pdf', 'Siti Aminah');
        $shipmentId = DB::table('shipments')->where('order_id', $order->id)->value('id');
        DB::table('shipments')->where('id', $shipmentId)->update(['label_path' => 'labels/a.pdf', 'raw_response' => '{"name":"Siti"}']);
        DB::table('shipment_trackings')->insert(['shipment_id' => $shipmentId, 'occurred_at' => now(), 'description' => 'DELIVERED TO [SITI]']);
        $payment = Payment::query()->create([
            'order_id' => $order->id, 'provider' => 'xendit', 'external_id' => 'inv-1', 'invoice_url' => 'https://checkout.xendit.test/inv-1',
            'amount' => $order->grand_total, 'status' => 'paid', 'expires_at' => now(), 'raw_response' => ['payer_email' => 'siti@example.test'],
        ]);
        DB::table('payment_webhook_logs')->insert(['provider' => 'xendit', 'event_id' => 'inv-1', 'status' => 'PAID', 'token_valid' => true, 'payload' => '{"payer_email":"siti@example.test"}']);
        deleteBuyerOf($order);

        // 31 Desember 2036 pukul 23.59 WIB: masih disimpan.
        Carbon::setTestNow('2036-12-31 16:59:59');
        $this->artisan('orders:erase-expired-personal-data')->assertSuccessful();
        expect($order->refresh()->personal_data_erased_at)->toBeNull();

        Carbon::setTestNow('2036-12-31 17:00:00');
        $this->artisan('orders:erase-expired-personal-data')->assertSuccessful();

        $order->refresh();
        expect($order->personal_data_erased_at)->not->toBeNull()
            ->and($order->notes)->toBeNull()
            ->and($order->cancel_reason)->toBeNull()
            ->and($order->grand_total)->toBeGreaterThan(0)
            ->and(Storage::disk('labels-test')->exists('labels/a.pdf'))->toBeFalse();
        foreach (['orders', 'order_complaints', 'order_status_histories', 'shipments', 'shipment_trackings', 'payments', 'payment_webhook_logs'] as $table) {
            expect(strtolower((string) DB::table($table)->get()->toJson()))->not->toContain('siti')->not->toContain('0812')->not->toContain('melawai');
        }
        // Angka dan jejak untuk pembukuan tetap ada.
        expect($payment->refresh()->only(['external_id', 'amount', 'status']))->toBe(['external_id' => 'inv-1', 'amount' => $order->grand_total, 'status' => 'paid'])
            ->and(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBeGreaterThan(0);

        $this->actingAs(retentionAdmin(), 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.archive.erased', true)
                ->where('order.shipping_address.recipient_name', 'Data dihapus'));
    });

    it('counts from the year of payment', function () {
        $order = paidOrder('2027-01-01 02:00:00', placedAt: '2026-12-31 10:00:00');
        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Completed->value]);
        deleteBuyerOf($order);

        Carbon::setTestNow('2037-06-01 00:00:00');
        $this->artisan('orders:erase-expired-personal-data');
        expect($order->refresh()->personal_data_erased_at)->toBeNull();

        Carbon::setTestNow('2038-01-01 00:00:00');
        $this->artisan('orders:erase-expired-personal-data');
        expect($order->refresh()->personal_data_erased_at)->not->toBeNull();
    });

    it('never touches the orders of an active account', function () {
        $order = deliveredOrder();
        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Completed->value]);

        Carbon::setTestNow('2040-01-01 00:00:00');
        $this->artisan('orders:erase-expired-personal-data');

        expect($order->refresh()->personal_data_erased_at)->toBeNull()
            ->and($order->shipping_address['recipient_name'])->toBe('Siti Aminah');
    });

    it('is scheduled daily', function () {
        $this->artisan('schedule:list')->expectsOutputToContain('orders:erase-expired-personal-data');
    });
});
