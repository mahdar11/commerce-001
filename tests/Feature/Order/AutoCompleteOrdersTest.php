<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Notification\Infrastructure\Mail\OrderCompletedMail;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'order.auto_complete_days' => 3,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Http::fake();
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

function completionAdmin(AdminRole $role = AdminRole::OrderAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

describe('auto-completion (FSD §6: delivered > 3 hari tanpa komplain → completed)', function () {
    it('completes orders delivered more than three days ago and thanks the buyer once', function () {
        $order = deliveredOrder();
        expect($order->delivered_at?->toIso8601String())->toBe('2026-12-10T03:00:00+00:00');

        Carbon::setTestNow('2026-12-13 03:00:01');
        $this->artisan('orders:auto-complete')->expectsOutputToContain('1 pesanan selesai.')->assertSuccessful();
        $this->artisan('orders:auto-complete')->expectsOutputToContain('0 pesanan selesai.')->assertSuccessful();

        $order->refresh();
        expect($order->status)->toBe(OrderStatus::Completed)
            ->and($order->completed_at?->toIso8601String())->toBe('2026-12-13T03:00:01+00:00');
        $history = OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'completed')->sole();
        expect($history->actor_type)->toBe('system')
            ->and($history->reason)->toBe('Otomatis 3 hari setelah diterima');

        Notification::assertSentOnDemandTimes(OrderCompletedMail::class, 1);
        Notification::assertSentOnDemand(OrderCompletedMail::class, function (OrderCompletedMail $mail, array $channels, $notifiable) use ($order) {
            return $notifiable->routes['mail'] === ['siti@example.test' => 'Siti Aminah']
                && $mail->toMail($notifiable)->subject === "Pesanan selesai: {$order->order_number}";
        });
    });

    it('waits until the full three days have passed', function () {
        $order = deliveredOrder();

        Carbon::setTestNow('2026-12-13 02:59:59');
        $this->artisan('orders:auto-complete')->assertSuccessful();

        expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
    });

    it('leaves orders with a complaint, however long ago they were delivered', function () {
        $order = deliveredOrder();
        $this->actingAs(Customer::findOrFail($order->customer_id), 'web')
            ->postJson("/api/v1/orders/{$order->ulid}/complaint", ['category' => 'wrong_size', 'description' => 'Ukuran yang datang L, saya pesan M.'])
            ->assertCreated();

        Carbon::setTestNow('2026-12-30 03:00:00');
        $this->artisan('orders:auto-complete')->assertSuccessful();

        expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
    });

    it('does not touch orders that are not delivered', function () {
        $shipped = deliveredOrder(until: OrderStatus::Shipped);

        Carbon::setTestNow('2026-12-30 03:00:00');
        $this->artisan('orders:auto-complete')->assertSuccessful();

        expect($shipped->refresh()->status)->toBe(OrderStatus::Shipped);
    });

    it('runs every day at 01:00 WIB', function () {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'orders:auto-complete'));

        expect($event)->not->toBeNull()
            ->and($event->expression)->toBe('0 1 * * *')
            ->and($event->timezone)->toBe('Asia/Jakarta');
    });
});

describe('completing from the admin panel', function () {
    it('lets the order team complete a delivered order without a complaint by hand', function () {
        $order = deliveredOrder();
        $admin = completionAdmin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/orders/{$order->ulid}/complete")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('flash.success', "Pesanan {$order->order_number} selesai.");

        expect($order->refresh()->status)->toBe(OrderStatus::Completed)
            ->and(OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'completed')->sole()->only(['actor_type', 'actor_id']))
            ->toBe(['actor_type' => 'admin', 'actor_id' => $admin->id]);
        Notification::assertSentOnDemandTimes(OrderCompletedMail::class, 1);
    });

    it('refuses to complete an order that is not delivered', function () {
        $shipped = deliveredOrder(until: OrderStatus::Shipped);

        $this->actingAs(completionAdmin(), 'admin')
            ->post("/admin/orders/{$shipped->ulid}/complete")
            ->assertSessionHasErrors(['order' => 'Status pesanan sudah berubah. Muat ulang halaman.']);
    });

    it('keeps completing to the order team (orders.process)', function (AdminRole $role, int $status) {
        $order = deliveredOrder();

        $this->actingAs(completionAdmin($role), 'admin')->post("/admin/orders/{$order->ulid}/complete")->assertStatus($status);
    })->with([
        'order admin' => [AdminRole::OrderAdmin, 302],
        'super admin' => [AdminRole::SuperAdmin, 302],
        'warehouse staff' => [AdminRole::WarehouseStaff, 403],
        'catalog admin' => [AdminRole::CatalogAdmin, 403],
    ]);

    it('shows when a delivered order completes by itself', function () {
        $order = deliveredOrder();

        $this->actingAs(completionAdmin(), 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.auto_complete_at', '2026-12-13T03:00:00+00:00')
                ->where('order.complaint', null)
                ->where('actions.complete', true));
    });
});
