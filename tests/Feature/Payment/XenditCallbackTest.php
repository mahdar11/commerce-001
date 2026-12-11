<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;
use Modules\Inventory\Infrastructure\Models\StockReservation;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Events\OrderPaid;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentUnavailable;
use Modules\Payment\Infrastructure\Jobs\ProcessXenditInvoiceCallback;
use Modules\Payment\Infrastructure\Models\Payment;
use Modules\Payment\Infrastructure\Models\PaymentWebhookLog;

const XENDIT_CALLBACK_URL = '/api/v1/webhooks/xendit/invoice';

beforeEach(function () {
    Sleep::fake();
    $this->seed(AdminRbacSeeder::class);
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => [
            'base_url' => 'https://api.xendit.test',
            'secret_key' => 'xnd_development_rahasia',
            'callback_token' => 'token-callback',
            'timeout' => 10,
        ],
    ]);
});

afterEach(fn () => Carbon::setTestNow());

function postXenditCallback(array $payload, ?string $token = 'token-callback'): TestResponse
{
    return test()->postJson(XENDIT_CALLBACK_URL, $payload, $token === null ? [] : ['x-callback-token' => $token]);
}

/** Order pending dengan invoice Xendit; stok gamis 5, 1 direservasi. */
function paidOrderSetup(string $confirmStatus = 'PAID', int $paidAmount = 162_000): array
{
    fakeXenditInvoice(confirmStatus: $confirmStatus, paidAmount: $paidAmount);
    [, $order] = checkoutOneGamis();
    $variantId = OrderItem::where('order_id', $order->id)->value('variant_id');
    InventoryStock::whereKey($variantId)->update(['on_hand' => 5]);

    return [$order, $variantId];
}

describe('verifying the callback (AC-04)', function () {
    it('refuses a missing or wrong token, leaves the order alone, and records the attempt', function (?string $token) {
        [$order] = paidOrderSetup();
        Log::spy();

        postXenditCallback(xenditCallback($order), $token)->assertForbidden();

        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment)
            ->and(Payment::sole()->status)->toBe('pending')
            ->and(PaymentWebhookLog::sole())
            ->token_valid->toBeFalse()
            ->processed_at->toBeNull();
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => $message === 'Callback Xendit dengan token salah');
    })->with(['missing' => [null], 'wrong' => ['token-palsu'], 'almost right' => ['token-callbacK']]);

    it('refuses every callback while the token is not configured', function () {
        [$order] = paidOrderSetup();
        config(['services.xendit.callback_token' => '']);

        postXenditCallback(xenditCallback($order), '')->assertForbidden();
        postXenditCallback(xenditCallback($order), null)->assertForbidden();

        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
    });

    it('still processes the real callback after a forged one with the same invoice id', function () {
        [$order] = paidOrderSetup();

        postXenditCallback(xenditCallback($order), 'token-palsu')->assertForbidden();
        postXenditCallback(xenditCallback($order))->assertOk();

        expect($order->fresh()->status)->toBe(OrderStatus::Paid);
    });

    it('rejects a payload without the invoice fields', function () {
        postXenditCallback(['status' => 'PAID'])->assertBadRequest();

        expect(PaymentWebhookLog::count())->toBe(0);
    });
});

describe('PAID (FSD §5)', function () {
    it('marks the order paid only after confirming with Xendit, and takes the stock for good', function () {
        Event::fake([OrderPaid::class]);
        [$order, $variantId] = paidOrderSetup();

        postXenditCallback(xenditCallback($order))->assertOk();

        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === XENDIT_INVOICES.'/6761f0a8c2b9a1d4e8f0a001'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('xnd_development_rahasia:')));

        expect($order->fresh())
            ->status->toBe(OrderStatus::Paid)
            ->paid_at->not->toBeNull()
            ->and(Payment::sole())
            ->status->toBe('paid')
            ->method->toBe('BANK_TRANSFER:BCA')
            ->paid_at->not->toBeNull()
            ->and(InventoryStock::find($variantId))
            ->on_hand->toBe(4)
            ->reserved->toBe(0)
            ->and(StockReservation::where('order_id', $order->id)->value('status'))->toBe('committed')
            ->and(StockMovement::where('type', 'out')->where('reference_id', $order->id)->sum('qty'))->toBe(1)
            ->and(OrderStatusHistory::where('order_id', $order->id)->latest('id')->first())
            ->to_status->toBe('paid')
            ->actor_type->toBe('payment')
            ->and(PaymentWebhookLog::sole())
            ->token_valid->toBeTrue()
            ->result->toBe('paid')
            ->processed_at->not->toBeNull();
        Event::assertDispatchedTimes(OrderPaid::class, 1);
    });

    it('processes a repeated callback once (AC-05)', function () {
        Event::fake([OrderPaid::class]);
        [$order, $variantId] = paidOrderSetup();

        postXenditCallback(xenditCallback($order))->assertOk();
        postXenditCallback(xenditCallback($order))->assertOk()->assertJsonPath('status', 'duplicate');
        postXenditCallback(xenditCallback($order, 'SETTLED'))->assertOk();

        expect(InventoryStock::find($variantId)->on_hand)->toBe(4)
            ->and(OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'paid')->count())->toBe(1)
            ->and(PaymentWebhookLog::where('token_valid', true)->count())->toBe(2)
            ->and(PaymentWebhookLog::where('status', 'SETTLED')->value('result'))->toBe('already_paid');
        Event::assertDispatchedTimes(OrderPaid::class, 1);
    });

    it('does not trust the callback body when Xendit says the invoice is not paid', function () {
        [$order] = paidOrderSetup(confirmStatus: 'PENDING');

        postXenditCallback(xenditCallback($order))->assertOk();

        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment)
            ->and(Payment::sole()->status)->toBe('pending')
            ->and(PaymentWebhookLog::sole()->result)->toBe('still_pending');
    });

    it('refuses a paid amount that differs from the order total', function (array $overrides, int $confirmedPaid) {
        [$order] = paidOrderSetup(paidAmount: $confirmedPaid);
        Log::spy();

        postXenditCallback(xenditCallback($order, overrides: $overrides))->assertOk();

        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment)
            ->and(PaymentWebhookLog::sole()->result)->toBe('amount_mismatch');
        Log::shouldHaveReceived('critical')->withArgs(fn (string $message) => $message === 'Pembayaran Xendit tidak cocok dengan order');
    })->with([
        'callback says less' => [['paid_amount' => 1_000], 162_000],
        'Xendit says less' => [[], 1_000],
    ]);

    it('ignores a callback for an unknown invoice or another order', function (Closure $payload) {
        [$order] = paidOrderSetup();

        postXenditCallback($payload($order))->assertOk();

        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
        Http::assertSentCount(1); // hanya pembuatan invoice; tanpa konfirmasi
    })->with([
        'unknown invoice' => [fn (Order $o) => xenditCallback($o, overrides: ['id' => 'invoice-lain'])],
        'other order number' => [fn (Order $o) => xenditCallback($o, overrides: ['external_id' => 'INV/20261210/ZZZZZZ'])],
    ]);

    it('keeps a payment that arrives after the order expired and flags it for a refund', function () {
        [$order] = paidOrderSetup();
        $this->travel(70)->minutes();
        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        Log::spy();

        postXenditCallback(xenditCallback($order))->assertOk();

        expect($order->fresh()->status)->toBe(OrderStatus::Expired)
            ->and(Payment::where('external_id', '6761f0a8c2b9a1d4e8f0a001')->value('status'))->toBe('paid')
            ->and(PaymentWebhookLog::where('token_valid', true)->value('result'))->toBe('paid_after_close');
        Log::shouldHaveReceived('critical')->withArgs(fn (string $message) => str_contains($message, 'perlu refund'));
    });

    it('leaves the callback unprocessed for a retry when Xendit cannot confirm', function () {
        [$order] = paidOrderSetup(confirmStatus: 'DOWN');
        $log = PaymentWebhookLog::create([
            'provider' => 'xendit', 'event_id' => '6761f0a8c2b9a1d4e8f0a001', 'status' => 'PAID', 'token_valid' => true, 'payload' => xenditCallback($order),
        ]);

        expect(fn () => app()->call([new ProcessXenditInvoiceCallback($log->id), 'handle']))->toThrow(PaymentUnavailable::class);

        expect($log->fresh()->processed_at)->toBeNull()
            ->and($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
    });
});

describe('EXPIRED and unpaid orders (AC-02)', function () {
    it('expires an unpaid order after the deadline plus a grace period and releases its stock', function () {
        [$order, $variantId] = paidOrderSetup();

        $this->travel(62)->minutes();
        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);

        $this->travel(5)->minutes();
        $this->artisan('orders:expire-unpaid')->assertSuccessful();

        expect($order->fresh()->status)->toBe(OrderStatus::Expired)
            ->and(InventoryStock::find($variantId)->reserved)->toBe(0)
            ->and(StockMovement::where('type', 'release')->where('reference_id', $order->id)->sum('qty'))->toBe(1)
            ->and(Payment::sole()->status)->toBe('expired');
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.xendit.test/invoices/6761f0a8c2b9a1d4e8f0a001/expire!');
    });

    it('marks the payment expired on an EXPIRED callback and expires the order once its time is up', function () {
        [$order] = paidOrderSetup(confirmStatus: 'EXPIRED');
        $this->travel(61)->minutes();

        postXenditCallback(xenditCallback($order, 'EXPIRED'))->assertOk();

        expect(Payment::sole()->status)->toBe('expired')
            ->and($order->fresh()->status)->toBe(OrderStatus::Expired);
    });

    it('keeps the order open on an early EXPIRED callback so the buyer can ask for a new link', function () {
        [$order] = paidOrderSetup(confirmStatus: 'EXPIRED');

        postXenditCallback(xenditCallback($order, 'EXPIRED'))->assertOk();

        expect(Payment::sole()->status)->toBe('expired')
            ->and($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
    });

    it('kills the payment link when the buyer cancels', function () {
        [$order] = paidOrderSetup();

        $this->actingAs(Customer::find($order->customer_id), 'web')
            ->postJson("/api/v1/orders/{$order->ulid}/cancel")->assertOk();

        expect(Payment::sole()->status)->toBe('expired');
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/invoices/6761f0a8c2b9a1d4e8f0a001/expire!'));
    });
});

it('keeps webhook logs unique per invoice and status for valid callbacks only', function () {
    $row = ['provider' => 'xendit', 'event_id' => 'inv-1', 'status' => 'PAID', 'created_at' => now()];
    DB::table('payment_webhook_logs')->insert([...$row, 'token_valid' => false]);
    DB::table('payment_webhook_logs')->insert([...$row, 'token_valid' => false]);
    DB::table('payment_webhook_logs')->insert([...$row, 'token_valid' => true]);

    expect(fn () => DB::transaction(fn () => DB::table('payment_webhook_logs')->insert([...$row, 'token_valid' => true])))
        ->toThrow(QueryException::class, 'payment_webhook_logs_valid_unique');
});
