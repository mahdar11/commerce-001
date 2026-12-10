<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\AwbCreationFailed;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;
use Modules\Shipping\Domain\Events\ShipmentAwbCreated;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;
use Modules\Shipping\Infrastructure\Models\Shipment;

const JNE_GENERATECNOTE = 'https://apiv2.jne.test/tracing/api/generatecnote';

beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
});

afterEach(fn () => Carbon::setTestNow());

/** Order Rp150.000 + ongkir REG yang sudah dibayar; resi belum dibuat karena job ditahan. */
function paidOrderAwaitingAwb(): Order
{
    Queue::fake([CreateJneAwbJob::class]);
    [, $order] = checkoutOneGamis();
    app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);

    return $order->refresh();
}

/** Driver JNE dengan kredensial uji dan data pengirim (gudang toko). */
function useJne(): void
{
    config([
        'shipping.driver' => 'jne',
        'services.jne' => [
            'base_url' => 'https://apiv2.jne.test', 'username' => 'TOKOFASHION', 'api_key' => 'kunci-jne-rahasia',
            'branch' => 'BDO000', 'cust_no' => '80012345', 'origin_code' => 'BDO10000', 'timeout' => 5,
        ],
        'shipping.shipper' => [
            'name' => 'Toko Fashion', 'phone' => '0221234567', 'address' => 'Jl. Braga No. 10, Sumur Bandung', 'city' => 'Bandung', 'zip' => '40111',
        ],
    ]);
    // Order dibuat dengan driver flat; kiriman dibuat seolah tarifnya dari JNE (asal gudang Bandung).
    Shipment::query()->update(['origin_code' => 'BDO10000']);
}

/** Menjalankan job langsung; Queue::fake di paidOrderAwaitingAwb menahan dispatch biasa. */
function runAwbJob(int $orderId): void
{
    app()->call([new CreateJneAwbJob($orderId), 'handle']);
}

function fakeGeneratecnote(string $fixture = 'generatecnote', int $status = 200): void
{
    Http::fake([JNE_GENERATECNOTE => Http::response(
        json_decode(file_get_contents(base_path("Modules/Shipping/Tests/Fixtures/jne/{$fixture}.json")), true),
        $status,
    )]);
}

describe('queueing the AWB job (AC-05)', function () {
    it('queues one CreateJneAwbJob on the shipping queue when the order is paid', function () {
        $order = paidOrderAwaitingAwb();

        Queue::assertPushedOn('shipping', CreateJneAwbJob::class, fn (CreateJneAwbJob $job) => $job->orderId === $order->id);
        Queue::assertPushed(CreateJneAwbJob::class, 1);
    });

    it('queues it only once when Xendit sends PAID twice', function () {
        config(['services.xendit.secret_key' => 'xnd_development_rahasia']);
        fakeXenditInvoice();
        Queue::fake([CreateJneAwbJob::class]);
        [, $order] = checkoutOneGamis();

        foreach ([1, 2] as $attempt) {
            $this->postJson('/api/v1/webhooks/xendit/invoice', xenditCallback($order), ['x-callback-token' => 'token-callback'])->assertOk();
        }

        expect($order->refresh()->status)->toBe(OrderStatus::Paid);
        Queue::assertPushed(CreateJneAwbJob::class, 1);
    });

    it('is unique per order and retries with backoff 1, 5, 15, 60, 180 minutes (FSD §6)', function () {
        $job = new CreateJneAwbJob(42);

        expect($job)->toBeInstanceOf(ShouldBeUnique::class)
            ->and($job->uniqueId())->toBe('42')
            ->and($job->tries)->toBe(6)
            ->and($job->backoff())->toBe([60, 300, 900, 3600, 10800])
            ->and($job->queue)->toBe('shipping');
    });
});

describe('creating the AWB with JNE (FR-12)', function () {
    it('sends generatecnote with the shipper, receiver and goods, then stores the AWB', function () {
        $order = paidOrderAwaitingAwb();
        useJne();
        fakeGeneratecnote();
        Event::fake([ShipmentAwbCreated::class]);

        runAwbJob($order->id);

        Http::assertSent(fn (Request $request) => $request->url() === JNE_GENERATECNOTE
            && $request->isForm()
            && $request['username'] === 'TOKOFASHION'
            && $request['api_key'] === 'kunci-jne-rahasia'
            && $request['OLSHOP_BRANCH'] === 'BDO000'
            && $request['OLSHOP_CUST'] === '80012345'
            && $request['OLSHOP_ORDERID'] === $order->order_number
            && $request['OLSHOP_SHIPPER_NAME'] === 'Toko Fashion'
            && $request['OLSHOP_SHIPPER_ADDR1'] === 'Jl. Braga No. 10, Sumur'
            && $request['OLSHOP_SHIPPER_ADDR2'] === 'Bandung'
            && $request['OLSHOP_SHIPPER_CITY'] === 'Bandung'
            && $request['OLSHOP_SHIPPER_ZIP'] === '40111'
            && $request['OLSHOP_SHIPPER_PHONE'] === '0221234567'
            && $request['OLSHOP_RECEIVER_NAME'] === 'Siti Aminah'
            && $request['OLSHOP_RECEIVER_ADDR1'] === 'Jl. Melawai No. 5'
            && $request['OLSHOP_RECEIVER_ADDR3'] === $order->shipping_address['district']
            && $request['OLSHOP_RECEIVER_CITY'] === 'Kota Jakarta Selatan'
            && $request['OLSHOP_RECEIVER_ZIP'] === '12110'
            && $request['OLSHOP_RECEIVER_PHONE'] === '081234567890'
            && $request['OLSHOP_ORIG'] === 'BDO10000'
            && $request['OLSHOP_DEST'] === 'CGK10101'
            && $request['OLSHOP_SERVICE'] === 'REG'
            && (string) $request['OLSHOP_WEIGHT'] === '1'
            && (string) $request['OLSHOP_QTY'] === '1'
            && (string) $request['OLSHOP_GOODSVALUE'] === '150000'
            && $request['OLSHOP_GOODSDESC'] === 'Pakaian dan aksesori fashion'
            && $request['OLSHOP_INS_FLAG'] === 'N'
            && $request['OLSHOP_COD_FLAG'] === 'N');

        $shipment = Shipment::where('order_id', $order->id)->sole();
        expect($shipment->awb_number)->toBe('0114541800009306')
            ->and($shipment->status)->toBe('awb_created')
            ->and($shipment->awb_error)->toBeNull();
        Event::assertDispatched(ShipmentAwbCreated::class, fn (ShipmentAwbCreated $e) => $e->orderId === $order->id && $e->awbNumber === '0114541800009306');
    });

    it('shows the AWB on the buyer\'s order page', function () {
        $order = paidOrderAwaitingAwb();
        useJne();
        fakeGeneratecnote();

        runAwbJob($order->id);

        $this->actingAs(Customer::findOrFail($order->customer_id), 'web')->get("/account/orders/{$order->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('order.shipment', ['service_name' => 'JNE Reguler', 'awb_number' => '0114541800009306', 'status' => 'awb_created', 'status_label' => 'Resi terbit', 'delivered_at' => null, 'tracking' => []]));
    });

    it('does nothing when the AWB already exists, so a repeated job never makes a second AWB (AC-05)', function () {
        $order = paidOrderAwaitingAwb();
        useJne();
        Shipment::where('order_id', $order->id)->update(['awb_number' => '0114541800000001', 'status' => 'awb_created']);
        Http::fake();

        runAwbJob($order->id);

        Http::assertNothingSent();
    });

    it('does nothing for an order that is no longer paid', function () {
        Queue::fake([CreateJneAwbJob::class]);
        [, $order] = checkoutOneGamis();
        useJne();
        Http::fake();

        runAwbJob($order->id);

        Http::assertNothingSent();
        expect(Shipment::where('order_id', $order->id)->value('awb_number'))->toBeNull();
    });

    it('gives a development AWB with the flat driver, without calling JNE', function () {
        $order = paidOrderAwaitingAwb();
        Http::fake();

        runAwbJob($order->id);

        Http::assertNothingSent();
        expect(Shipment::where('order_id', $order->id)->value('awb_number'))->toMatch('/^DEV\d{12}$/');
    });
});

describe('when JNE fails (AC-06)', function () {
    beforeEach(fn () => $this->seed(AdminRbacSeeder::class));

    it('throws so the queue retries later, and keeps the shipment waiting', function () {
        $order = paidOrderAwaitingAwb();
        useJne();
        fakeGeneratecnote(status: 503);
        Log::spy();

        expect(fn () => app()->call([new CreateJneAwbJob($order->id), 'handle']))->toThrow(ShippingUnavailable::class);

        expect(Shipment::where('order_id', $order->id)->sole())->awb_number->toBeNull()->status->toBe('pending');
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $message === 'JNE generatecnote gagal'
            && ! str_contains(json_encode($context), 'kunci-jne-rahasia'));
    });

    it('fails at once when JNE rejects the data, because retrying will not help', function (string $fixture, int $status) {
        $order = paidOrderAwaitingAwb();
        useJne();
        fakeGeneratecnote($fixture, $status);
        $job = (new CreateJneAwbJob($order->id))->withFakeQueueInteractions();

        app()->call([$job, 'handle']);

        $job->assertFailed();
        expect(Shipment::where('order_id', $order->id)->value('awb_number'))->toBeNull();
    })->with([
        'invalid data' => ['generatecnote-rejected', 200],
        'wrong credentials (4xx)' => ['generatecnote-rejected', 401],
    ]);

    it('records the error and emails the admins who can enter an AWB by hand after the last try', function () {
        Notification::fake();
        $order = paidOrderAwaitingAwb();
        $orderAdmin = AdminUser::factory()->withRole(AdminRole::OrderAdmin)->create();
        $superAdmin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->create();
        $catalogAdmin = AdminUser::factory()->withRole(AdminRole::CatalogAdmin)->create();
        $inactive = AdminUser::factory()->withRole(AdminRole::OrderAdmin)->create(['is_active' => false]);

        (new CreateJneAwbJob($order->id))->failed(ShippingUnavailable::awb());

        $shipment = Shipment::where('order_id', $order->id)->sole();
        expect($shipment->awb_error)->toBe('Resi JNE belum bisa dibuat.')
            ->and($shipment->awb_failed_at?->toIso8601String())->toBe('2026-12-10T03:00:00+00:00');
        Notification::assertSentTo([$orderAdmin, $superAdmin], AwbCreationFailed::class,
            fn (AwbCreationFailed $n) => $n->orderNumber === $order->order_number && $n->reason === 'Resi JNE belum bisa dibuat.');
        Notification::assertNotSentTo([$catalogAdmin, $inactive], AwbCreationFailed::class);
    });
});
