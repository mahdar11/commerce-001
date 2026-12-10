<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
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
use Modules\Identity\Infrastructure\Notifications\DeliveryFailed;
use Modules\Notification\Infrastructure\Mail\OrderDeliveredMail;
use Modules\Order\Application\Admin\AdminOrderActions;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Application\SyncTracking;
use Modules\Shipping\Domain\Contracts\Shipments;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;
use Modules\Shipping\Infrastructure\Jobs\SyncJneTrackingJob;
use Modules\Shipping\Infrastructure\Jobs\TrackShipmentJob;
use Modules\Shipping\Infrastructure\Models\Shipment;
use Modules\Shipping\Infrastructure\Models\ShipmentTracking;

const JNE_TRACKING = 'https://apiv2.jne.test/tracing/api/list/v1/cnote/';

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    // Satu stub untuk semua request: Http::fake memakai stub pertama yang cocok, jadi tracking JNE
    // dibaca dari tabel yang diisi fakeJneTracking(), selain itu (invoice Xendit) dijawab kosong.
    Http::fake(fn (Request $request) => app()->bound('test.jne-tracking')
        ? (app('test.jne-tracking')[$request->url()] ?? Http::response())
        : Http::response());
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

/** Order yang sudah dibayar, punya resi $awb, dan sudah ditandai admin diserahkan ke JNE. */
function orderHandedToJne(string $awb = '0114541800009306', string $email = 'siti@example.test'): Order
{
    [, $order] = checkoutOneGamis(Customer::factory()->create(['name' => 'Siti Aminah', 'email' => $email]));
    $machine = app(OrderStateMachine::class);
    $machine->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);
    app(Shipments::class)->assignAwb($order->id, $awb);
    $machine->transition($order->id, OrderStatus::Paid, OrderStatus::Processing, 'admin', 1);
    app(AdminOrderActions::class)->ship($order->refresh(), 1);

    return $order->refresh();
}

function useJneTracking(): void
{
    config(['shipping.driver' => 'jne', 'services.jne' => [
        'base_url' => 'https://apiv2.jne.test', 'username' => 'TOKOFASHION', 'api_key' => 'kunci-jne-rahasia',
        'branch' => 'BDO000', 'cust_no' => '80012345', 'origin_code' => 'BDO10000', 'timeout' => 5,
    ]]);
}

/** @param array<string, array{0: string, 1?: int}> $byAwb AWB => [fixture, status HTTP] */
function fakeJneTracking(array $byAwb): void
{
    $responses = [];
    foreach ($byAwb as $awb => $spec) {
        $responses[JNE_TRACKING.$awb] = Http::response(
            json_decode((string) file_get_contents(base_path("Modules/Shipping/Tests/Fixtures/jne/{$spec[0]}.json")), true),
            $spec[1] ?? 200,
        );
    }
    app()->instance('test.jne-tracking', $responses);
}

function syncTracking(): void
{
    $sync = app(SyncTracking::class);
    foreach ($sync->dueShipmentIds() as $id) {
        $sync->syncShipment($id);
    }
}

function shipmentOf(Order $order): Shipment
{
    return Shipment::query()->where('order_id', $order->id)->sole();
}

describe('JNE tracking (FSD §6)', function () {
    it('marks the shipment and order delivered and emails the buyer exactly once (AC-10)', function () {
        $order = orderHandedToJne();
        useJneTracking();
        fakeJneTracking(['0114541800009306' => ['tracking-delivered']]);

        syncTracking();
        syncTracking();

        $shipment = shipmentOf($order);
        expect($shipment->status)->toBe('delivered')
            ->and($shipment->delivered_at?->toIso8601String())->toBe('2026-12-12T07:05:00+00:00')
            ->and(ShipmentTracking::where('shipment_id', $shipment->id)->count())->toBe(3)
            ->and($order->refresh()->status)->toBe(OrderStatus::Delivered)
            ->and(OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'delivered')->sole()->actor_type)->toBe('shipping');

        Notification::assertSentOnDemandTimes(OrderDeliveredMail::class, 1);
        Notification::assertSentOnDemand(OrderDeliveredMail::class, function (OrderDeliveredMail $mail, array $channels, $notifiable) use ($order) {
            $message = $mail->toMail($notifiable);

            return $notifiable->routes['mail'] === ['siti@example.test' => 'Siti Aminah']
                && $message->subject === "Pesanan diterima: {$order->order_number}"
                && str_contains(implode(' ', $message->introLines), '12 Desember 2026, 14.05 WIB');
        });
    });

    it('asks JNE with the AWB and account credentials, reading history times as WIB', function () {
        $order = orderHandedToJne();
        useJneTracking();
        fakeJneTracking(['0114541800009306' => ['tracking-in-transit']]);

        syncTracking();

        Http::assertSent(fn (Request $request) => $request->url() === JNE_TRACKING.'0114541800009306'
            && $request->method() === 'POST'
            && $request['username'] === 'TOKOFASHION'
            && $request['api_key'] === 'kunci-jne-rahasia');
        $event = ShipmentTracking::where('shipment_id', shipmentOf($order)->id)->sole();
        expect($event->occurred_at->toIso8601String())->toBe('2026-12-10T10:00:00+00:00')
            ->and($event->code)->toBe('RC1')
            ->and($event->description)->toBe('SHIPMENT RECEIVED BY JNE COUNTER OFFICER AT [BANDUNG]')
            ->and(shipmentOf($order)->status)->toBe('in_transit')
            ->and($order->refresh()->status)->toBe(OrderStatus::Shipped);
        Notification::assertSentOnDemandTimes(OrderDeliveredMail::class, 0);
    });

    it('flags a returned parcel as failed delivery and tells the order team', function () {
        $team = AdminUser::factory()->withRole(AdminRole::OrderAdmin)->withTwoFactorConfirmed()->create();
        $catalog = AdminUser::factory()->withRole(AdminRole::CatalogAdmin)->withTwoFactorConfirmed()->create();
        $order = orderHandedToJne();
        useJneTracking();
        fakeJneTracking(['0114541800009306' => ['tracking-returned']]);

        syncTracking();
        syncTracking();

        expect(shipmentOf($order)->status)->toBe('delivery_failed')
            ->and($order->refresh()->status)->toBe(OrderStatus::DeliveryFailed)
            ->and(OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'delivery_failed')->sole()->reason)
            ->toBe('JNE: RETURN TO SHIPPER [ALAMAT TIDAK DITEMUKAN]');
        Notification::assertSentTo($team, DeliveryFailed::class);
        Notification::assertNotSentTo($catalog, DeliveryFailed::class);
        Notification::assertSentTimes(DeliveryFailed::class, 1);
    });

    it('leaves everything as is when JNE does not know the AWB yet', function () {
        $order = orderHandedToJne();
        useJneTracking();
        fakeJneTracking(['0114541800009306' => ['tracking-not-found']]);

        syncTracking();

        expect(shipmentOf($order)->status)->toBe('awb_created')
            ->and(ShipmentTracking::count())->toBe(0);
    });

    it('keeps going with the other parcels when JNE fails for one', function () {
        $broken = orderHandedToJne('0114541800000001', 'a@example.test');
        $fine = orderHandedToJne('0114541800009306', 'b@example.test');
        useJneTracking();
        fakeJneTracking(['0114541800000001' => ['tracking-not-found', 502], '0114541800009306' => ['tracking-delivered']]);

        syncTracking();

        expect(shipmentOf($broken)->status)->toBe('awb_created')
            ->and(shipmentOf($fine)->status)->toBe('delivered');
    });

    it('only follows parcels handed to JNE and not yet finished', function () {
        [, $notShipped] = checkoutOneGamis(Customer::factory()->create());
        app(OrderStateMachine::class)->transition($notShipped->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);
        app(Shipments::class)->assignAwb($notShipped->id, '0114541800000002');
        $shipped = orderHandedToJne();
        $done = orderHandedToJne('0114541800000003', 'c@example.test');
        Shipment::where('order_id', $done->id)->update(['status' => 'delivered', 'delivered_at' => now()]);

        expect(app(SyncTracking::class)->dueShipmentIds())->toBe([shipmentOf($shipped)->id]);
    });
});

describe('local tracking without a JNE account (SHIPPING_DRIVER=flat)', function () {
    it('walks a DEV parcel from pickup to delivered within minutes', function () {
        $order = orderHandedToJne('DEV000000000001');

        syncTracking();
        expect(shipmentOf($order)->status)->toBe('in_transit')
            ->and(ShipmentTracking::count())->toBe(1);

        Carbon::setTestNow(now()->addMinutes(3));
        syncTracking();
        expect(shipmentOf($order)->status)->toBe('in_transit')
            ->and(ShipmentTracking::count())->toBe(2);

        Carbon::setTestNow(now()->addMinutes(3));
        syncTracking();
        expect(shipmentOf($order)->status)->toBe('delivered')
            ->and($order->refresh()->status)->toBe(OrderStatus::Delivered)
            ->and(ShipmentTracking::count())->toBe(3);
        Notification::assertSentOnDemandTimes(OrderDeliveredMail::class, 1);
    });
});

describe('running the sync', function () {
    it('runs immediately from the command and reports each parcel', function () {
        orderHandedToJne('DEV000000000001');

        $this->artisan('shipping:sync-tracking')
            ->expectsOutputToContain('DEV000000000001: Dalam perjalanan')
            ->expectsOutputToContain('1 kiriman diperiksa')
            ->assertSuccessful();
    });

    it('is scheduled every two hours and fans out one queued job per parcel', function () {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->description, SyncJneTrackingJob::class));
        expect($event)->not->toBeNull()->and($event->expression)->toBe('0 */2 * * *');

        $order = orderHandedToJne('DEV000000000001');
        Queue::fake([TrackShipmentJob::class]);
        app()->call([new SyncJneTrackingJob, 'handle']);

        Queue::assertPushedOn('shipping', TrackShipmentJob::class, fn (TrackShipmentJob $job) => $job->shipmentId === shipmentOf($order)->id);
    });
});

describe('tracking on order pages', function () {
    it('shows the buyer the tracking history, newest first', function () {
        $order = orderHandedToJne();
        useJneTracking();
        fakeJneTracking(['0114541800009306' => ['tracking-delivered']]);
        syncTracking();

        $this->actingAs(Customer::where('email', 'siti@example.test')->sole(), 'web')
            ->get("/account/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.status', 'delivered')
                ->where('order.shipment.status_label', 'Diterima')
                ->where('order.shipment.delivered_at', '2026-12-12T07:05:00+00:00')
                ->has('order.shipment.tracking', 3)
                ->where('order.shipment.tracking.0.description', 'DELIVERED TO [SITI AMINAH | 12-12-2026 14:05 | BANDUNG]')
                ->where('order.shipment.tracking.0.occurred_at', '2026-12-12T07:05:00+00:00'));
    });

    it('shows the same history to the order team', function () {
        $order = orderHandedToJne('DEV000000000001');
        syncTracking();
        $admin = AdminUser::factory()->withRole(AdminRole::OrderAdmin)->withTwoFactorConfirmed()->create();

        $this->actingAs($admin, 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page->has('order.shipment.tracking', 1));
    });
});
