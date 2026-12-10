<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Services;

use DateTimeImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modules\Customer\Domain\Contracts\CustomerProfiles;
use Modules\Order\Domain\Contracts\PayableOrders;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentNotAllowed;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentUnavailable;
use Modules\Payment\Domain\Contracts\PaymentLink;
use Modules\Payment\Domain\Contracts\StartsPayments;
use Modules\Payment\Domain\Gateway\InvoiceRequest;
use Modules\Payment\Domain\Gateway\PaymentGateway;
use Modules\Payment\Infrastructure\Models\Payment;
use Psr\Log\LoggerInterface;

final class InvoicePaymentStarter implements StartsPayments
{
    /** Invoice yang tersisa kurang dari ini tidak dibuat: pembeli tidak sempat membayar. */
    private const MIN_DURATION_SECONDS = 60;

    public function __construct(
        private readonly PayableOrders $orders,
        private readonly CustomerProfiles $customers,
        private readonly PaymentGateway $gateway,
        private readonly LoggerInterface $log,
    ) {}

    public function linkFor(int $orderId): PaymentLink
    {
        $order = $this->orders->find($orderId) ?? throw PaymentNotAllowed::notAwaitingPayment();

        if (! $order->awaitingPayment) {
            throw PaymentNotAllowed::notAwaitingPayment();
        }

        $remaining = $order->paymentExpiresAt->getTimestamp() - now()->getTimestamp();

        if ($remaining < self::MIN_DURATION_SECONDS) {
            throw PaymentNotAllowed::deadlinePassed();
        }

        $active = $this->activePayment($orderId);
        if ($active !== null) {
            return $active;
        }

        $payer = $this->customers->find($order->customerId) ?? throw PaymentUnavailable::gateway();

        // Di luar transaksi DB: memanggil API Xendit.
        $invoice = $this->gateway->createInvoice(new InvoiceRequest(
            $order, $payer->name, $payer->email, $remaining, url("/account/orders/{$order->ulid}"),
        ));

        try {
            DB::transaction(fn () => Payment::create([
                'order_id' => $orderId,
                'provider' => 'xendit',
                'external_id' => $invoice->id,
                'invoice_url' => $invoice->url,
                'amount' => $order->grandTotal->amount,
                'status' => 'pending',
                'expires_at' => $invoice->expiresAt,
                'raw_response' => $invoice->raw,
            ]));
        } catch (UniqueConstraintViolationException) {
            // Request lain membuat invoice lebih dulu; pakai yang tersimpan.
            $this->log->notice('Invoice Xendit ganda untuk satu order', ['order' => $order->number, 'invoice' => $invoice->id]);

            return $this->activePayment($orderId) ?? throw PaymentUnavailable::gateway();
        }

        return new PaymentLink($invoice->url, $invoice->expiresAt);
    }

    private function activePayment(int $orderId): ?PaymentLink
    {
        $payment = Payment::query()
            ->where('order_id', $orderId)
            ->where('status', 'pending')
            ->where('expires_at', '>', now()->addSeconds(self::MIN_DURATION_SECONDS))
            ->first();

        return $payment === null ? null : new PaymentLink($payment->invoice_url, DateTimeImmutable::createFromInterface($payment->expires_at));
    }
}
