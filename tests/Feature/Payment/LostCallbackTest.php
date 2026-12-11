<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\PaymentNeedsAttention;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Payment\Infrastructure\Jobs\ProcessXenditInvoiceCallback;
use Modules\Payment\Infrastructure\Models\Payment;
use Modules\Payment\Infrastructure\Models\PaymentWebhookLog;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

/**
 * Laporan keamanan 2026-12-12, S1 dan S2: uang pembeli yang sudah masuk tidak boleh hilang jejaknya.
 */
beforeEach(function () {
    Sleep::fake();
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
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

function sendCallback(Order $order, string $status = 'PAID', array $overrides = []): TestResponse
{
    return test()->postJson('/api/v1/webhooks/xendit/invoice', xenditCallback($order, $status, $overrides), ['x-callback-token' => 'token-callback']);
}

/** Callback sah yang tersimpan, tetapi job-nya tidak pernah selesai (Redis mati, worker mati). */
function strandedCallback(Order $order, string $status = 'PAID'): PaymentWebhookLog
{
    return PaymentWebhookLog::create([
        'provider' => 'xendit', 'event_id' => '6761f0a8c2b9a1d4e8f0a001', 'status' => $status,
        'token_valid' => true, 'payload' => xenditCallback($order, $status),
    ])->refresh();
}

describe('a stored callback whose job was lost (S1)', function () {
    it('is processed when Xendit sends the same callback again', function () {
        fakeXenditInvoice();
        [, $order] = checkoutOneGamis();
        strandedCallback($order);

        sendCallback($order)->assertOk()->assertJsonPath('status', 'accepted');

        expect($order->fresh()->status)->toBe(OrderStatus::Paid)
            ->and(PaymentWebhookLog::sole()->result)->toBe('paid');
    });

    it('is retried by the scheduler, without the queue', function () {
        fakeXenditInvoice();
        [, $order] = checkoutOneGamis();
        $log = strandedCallback($order);
        Queue::fake();

        $this->travel(6)->minutes();
        $this->artisan('payments:retry-callbacks')->assertSuccessful();

        expect($order->fresh()->status)->toBe(OrderStatus::Paid)
            ->and($log->fresh()->result)->toBe('paid');
        Queue::assertNotPushed(ProcessXenditInvoiceCallback::class);
    });

    it('leaves a callback alone while its own job may still be running, or after three days', function (int $minutes) {
        fakeXenditInvoice();
        [, $order] = checkoutOneGamis();
        $log = strandedCallback($order);

        $this->travel($minutes)->minutes();
        $this->artisan('payments:retry-callbacks')->assertSuccessful();

        expect($log->fresh()->processed_at)->toBeNull();
    })->with(['too fresh' => [3], 'too old' => [3 * 24 * 60 + 5]]);

    it('never processes a callback with a wrong token', function () {
        fakeXenditInvoice();
        [, $order] = checkoutOneGamis();
        strandedCallback($order)->update(['token_valid' => false]);

        $this->travel(6)->minutes();
        $this->artisan('payments:retry-callbacks')->assertSuccessful();

        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
    });

    it('goes on with the other callbacks when one cannot be confirmed', function () {
        fakeXenditInvoice(confirmStatus: 'DOWN');
        [, $order] = checkoutOneGamis();
        $stuck = strandedCallback($order);
        $unknown = PaymentWebhookLog::create([
            'provider' => 'xendit', 'event_id' => 'invoice-lain', 'status' => 'PAID', 'token_valid' => true, 'payload' => xenditCallback($order),
        ]);

        $this->travel(6)->minutes();
        $this->artisan('payments:retry-callbacks')->assertSuccessful();

        expect($stuck->fresh()->processed_at)->toBeNull()
            ->and($unknown->fresh()->result)->toBe('unknown_invoice');
    });

    it('holds back the expiry of the order until shortly before its stock is released', function () {
        fakeXenditInvoice(confirmStatus: 'DOWN');
        [, $order] = checkoutOneGamis();
        strandedCallback($order);

        $this->travel(70)->minutes();
        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);

        $this->travel(16)->minutes(); // menit ke-86; stok dilepas di menit ke-90
        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        expect($order->fresh()->status)->toBe(OrderStatus::Expired);
    });

    it('does not hold back the expiry for an EXPIRED callback or a forged one', function (string $status, bool $tokenValid) {
        fakeXenditInvoice(confirmStatus: 'DOWN');
        [, $order] = checkoutOneGamis();
        strandedCallback($order, $status)->update(['token_valid' => $tokenValid]);

        $this->travel(70)->minutes();
        $this->artisan('orders:expire-unpaid')->assertSuccessful();

        expect($order->fresh()->status)->toBe(OrderStatus::Expired);
    })->with(['EXPIRED' => ['EXPIRED', true], 'forged' => ['PAID', false]]);
});

describe('money that needs a person (S2)', function () {
    function orderTeam(): AdminUser
    {
        test()->seed(AdminRbacSeeder::class);

        return AdminUser::factory()->withRole(AdminRole::OrderAdmin)->withTwoFactorConfirmed()->create();
    }

    it('mails the order team when a payment arrives after the order was closed', function () {
        $staff = orderTeam();
        $catalog = AdminUser::factory()->withRole(AdminRole::CatalogAdmin)->create();
        $inactive = AdminUser::factory()->withRole(AdminRole::OrderAdmin)->create(['is_active' => false]);
        fakeXenditInvoice();
        [, $order] = checkoutOneGamis();
        $this->travel(70)->minutes();
        $this->artisan('orders:expire-unpaid')->assertSuccessful();

        sendCallback($order)->assertOk();

        Notification::assertSentTo($staff, function (PaymentNeedsAttention $mail) use ($staff, $order) {
            $text = implode(' ', $mail->toMail($staff)->introLines);

            return str_contains($text, $order->order_number) && str_contains($text, '162.000') && str_contains($text, 'kembalikan');
        });
        Notification::assertNotSentTo([$catalog, $inactive], PaymentNeedsAttention::class);
    });

    it('mails the order team when the amount differs from the order', function () {
        $staff = orderTeam();
        fakeXenditInvoice(paidAmount: 1_000);
        [, $order] = checkoutOneGamis();

        sendCallback($order)->assertOk();

        Notification::assertSentTo($staff, fn (PaymentNeedsAttention $mail) => str_contains(implode(' ', $mail->toMail($staff)->introLines), 'tidak sama'));
    });

    it('mails the order team when Xendit calls it paid but does not confirm it', function (string $confirm) {
        $staff = orderTeam();
        fakeXenditInvoice(confirmStatus: $confirm);
        [, $order] = checkoutOneGamis();

        sendCallback($order)->assertOk();

        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
        Notification::assertSentToTimes($staff, PaymentNeedsAttention::class, 1);
    })->with(['PENDING', 'EXPIRED']);

    it('mails the order team when the callback could not be processed at all', function () {
        $staff = orderTeam();
        fakeXenditInvoice(confirmStatus: 'DOWN');
        [, $order] = checkoutOneGamis();
        $log = strandedCallback($order);

        (new ProcessXenditInvoiceCallback($log->id))->failed(new RuntimeException('Redis mati'));

        Notification::assertSentTo($staff, fn (PaymentNeedsAttention $mail) => str_contains(implode(' ', $mail->toMail($staff)->introLines), $order->order_number));
    });

    it('stays quiet for an ordinary payment, an unpaid invoice, and a failed EXPIRED callback', function () {
        $staff = orderTeam();
        fakeXenditInvoice();
        [, $order] = checkoutOneGamis();
        $log = strandedCallback($order, 'EXPIRED');

        sendCallback($order)->assertOk();
        (new ProcessXenditInvoiceCallback($log->id))->failed(new RuntimeException('x'));

        expect(Payment::sole()->status)->toBe('paid');
        Notification::assertNotSentTo($staff, PaymentNeedsAttention::class);
    });
});

it('prunes rejected callbacks after 90 days and keeps the valid ones (S8)', function () {
    foreach ([['palsu-lama', false, 91], ['palsu-baru', false, 89], ['asli-lama', true, 400]] as [$id, $valid, $days]) {
        $log = PaymentWebhookLog::create(['provider' => 'xendit', 'event_id' => $id, 'status' => 'PAID', 'token_valid' => $valid]);
        PaymentWebhookLog::whereKey($log->id)->update(['created_at' => now()->subDays($days)]);
    }

    $this->artisan('payments:prune-callbacks')->assertSuccessful();

    expect(PaymentWebhookLog::orderBy('id')->pluck('event_id')->all())->toBe(['palsu-baru', 'asli-lama']);
});
