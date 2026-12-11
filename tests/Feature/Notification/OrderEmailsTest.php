<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Notification\Infrastructure\Listeners\SendOrderEmails;
use Modules\Notification\Infrastructure\Mail\OrderAwaitingPayment;
use Modules\Notification\Infrastructure\Mail\OrderCancelledMail;
use Modules\Notification\Infrastructure\Mail\OrderExpiredMail;
use Modules\Notification\Infrastructure\Mail\OrderPaymentReceived;
use Modules\Notification\Infrastructure\Mail\OrderShipped;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Events\OrderPaid;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;
use Modules\Shipping\Infrastructure\Models\Shipment;

beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Http::fake();
    Notification::fake();
});

afterEach(fn () => Carbon::setTestNow());

function buyerOrder(): Order
{
    [, $order] = checkoutOneGamis(Customer::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test']));

    return $order;
}

/** Email yang terkirim ke alamat pembeli, sudah dirender. */
function mailTo(string $class): MailMessage
{
    $sent = null;
    Notification::assertSentOnDemand($class, function ($notification, array $channels, AnonymousNotifiable $notifiable) use (&$sent) {
        $sent = $notification->toMail($notifiable);

        return $notifiable->routes['mail'] === ['siti@example.test' => 'Siti Aminah'];
    });

    return $sent;
}

function mailText(MailMessage $mail): string
{
    return implode("\n", [...$mail->introLines, (string) $mail->actionText, (string) $mail->actionUrl, ...$mail->outroLines]);
}

describe('order emails to the buyer (FSD §9)', function () {
    it('sends "awaiting payment" with total, deadline in WIB and the order link when the order is placed', function () {
        $order = buyerOrder();

        $mail = mailTo(OrderAwaitingPayment::class);
        $text = mailText($mail);

        expect($mail->subject)->toBe("Menunggu pembayaran: {$order->order_number}")
            ->and($mail->greeting)->toBe('Halo, Siti Aminah')
            ->and($text)->toContain('Total Rp162.000')
            ->toContain('Bayar sebelum 10 Desember 2026, 11.00 WIB')
            ->toContain('1 × ')
            ->and($mail->actionText)->toBe('Bayar sekarang')
            ->and($mail->actionUrl)->toEndWith("/account/orders/{$order->ulid}")
            ->and((string) $mail->render())->toContain('Bayar sekarang')->toContain('Halo, Siti Aminah');
    });

    it('lists the voucher discount, so the numbers add up (FR-14)', function () {
        voucher();
        [$customer, $address] = buyerWithAddress(Customer::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test']));
        addToCart($customer, sellableVariant(price: 150_000), 1);
        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG', 'voucher_code' => 'HEMAT20'])->assertCreated();

        expect(mailText(mailTo(OrderAwaitingPayment::class)))
            ->toContain("Diskon voucher HEMAT20 −Rp20.000\nOngkir Rp12.000\nTotal Rp142.000");
    });

    it('sends "payment received" once the order is paid', function () {
        Queue::fake([CreateJneAwbJob::class]);
        $order = buyerOrder();

        app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);

        $mail = mailTo(OrderPaymentReceived::class);
        expect($mail->subject)->toBe("Pembayaran diterima: {$order->order_number}")
            ->and(mailText($mail))->toContain('Rp162.000')->toContain('sedang kami siapkan');
    });

    it('sends "order shipped" with the JNE AWB once the AWB is issued', function () {
        Queue::fake([CreateJneAwbJob::class]);
        $order = buyerOrder();
        app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);

        app()->call([new CreateJneAwbJob($order->id), 'handle']);

        $mail = mailTo(OrderShipped::class);
        $awb = Shipment::where('order_id', $order->id)->value('awb_number');
        expect($mail->subject)->toBe("Nomor resi pesanan {$order->order_number}")
            ->and(mailText($mail))->toContain("No. resi JNE Reguler: {$awb}")->toContain('jne.co.id');
    });

    it('tells the buyer when the order is cancelled, with the reason', function () {
        $order = buyerOrder();

        app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Cancelled, 'admin', 1, 'Stok rusak saat dicek');

        $mail = mailTo(OrderCancelledMail::class);
        expect($mail->subject)->toBe("Pesanan dibatalkan: {$order->order_number}")
            ->and(mailText($mail))->toContain('Alasan: Stok rusak saat dicek');
    });

    it('tells the buyer when the payment deadline passed', function () {
        $order = buyerOrder();

        app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Expired, 'system', null, 'Batas bayar lewat');

        $mail = mailTo(OrderExpiredMail::class);
        expect($mail->subject)->toBe("Batas pembayaran lewat: {$order->order_number}")
            ->and(mailText($mail))->toContain('dibatalkan otomatis');
    });
});

it('works in the notifications queue so a slow mail server never holds up checkout or the Xendit callback', function () {
    expect(app(SendOrderEmails::class))
        ->toBeInstanceOf(ShouldQueue::class)
        ->and((new ReflectionClass(SendOrderEmails::class))->getProperty('queue')->getDefaultValue())->toBe('notifications');
});

it('skips the email when the order no longer exists', function () {
    app(SendOrderEmails::class)->handle(new OrderPaid(999_999, 'INV/X'));

    Notification::assertNothingSent();
});
