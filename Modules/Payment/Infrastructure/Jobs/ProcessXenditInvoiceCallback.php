<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Contracts\OrderLifecycle;
use Modules\Order\Domain\Contracts\PayableOrder;
use Modules\Order\Domain\Contracts\PayableOrders;
use Modules\Payment\Domain\Events\PaymentNeedsReview;
use Modules\Payment\Domain\Gateway\GatewayInvoice;
use Modules\Payment\Domain\Gateway\PaymentGateway;
use Modules\Payment\Infrastructure\Models\Payment;
use Modules\Payment\Infrastructure\Models\PaymentWebhookLog;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Memproses callback invoice yang tersimpan (FSD §5): cocokkan invoice dan order, konfirmasi status ke
 * Xendit, lalu ubah payment dan order. Satu-satunya jalan order menjadi paid (aturan 4).
 */
final class ProcessXenditInvoiceCallback implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public function __construct(public readonly int $logId)
    {
        $this->onQueue('payments');
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(PaymentGateway $gateway, PayableOrders $orders, OrderLifecycle $lifecycle, LoggerInterface $log): void
    {
        $entry = PaymentWebhookLog::query()->find($this->logId);

        if ($entry === null || $entry->processed_at !== null) {
            return;
        }

        $payment = Payment::query()->where('provider', 'xendit')->where('external_id', $entry->event_id)->first();

        if ($payment === null) {
            $this->finish($entry, null, 'unknown_invoice');

            return;
        }

        $order = $orders->find($payment->order_id);

        if ($order === null || ($entry->payload['external_id'] ?? null) !== $order->number) {
            $log->warning('Callback Xendit untuk order yang tidak cocok', ['invoice' => $entry->event_id]);
            $this->finish($entry, $payment->id, 'order_mismatch');

            return;
        }

        if ($entry->status === 'PENDING') {
            $this->finish($entry, $payment->id, 'ignored');

            return;
        }

        // Isi callback tidak dipercaya: status dan jumlah diambil ulang dari Xendit. Gagal → job diulang.
        $invoice = $gateway->findInvoice($payment->external_id);

        $result = match (true) {
            $invoice->isPaid() => $this->paid($entry, $payment, $order, $invoice, $lifecycle, $log),
            $invoice->status === 'EXPIRED' => $this->expired($payment, $order, $lifecycle),
            default => 'still_pending',
        };

        $unconfirmed = $entry->reportsPaid() && ! $invoice->isPaid();
        if ($unconfirmed) {
            $log->critical('Xendit mengabarkan lunas tetapi tidak mengonfirmasi', ['order' => $order->number, 'invoice' => $payment->external_id, 'status' => $invoice->status]);
        }

        $this->finish($entry, $payment->id, $result);

        // Setelah callback tercatat selesai: kegagalan mengirim peringatan tidak boleh mengulang pembayaran.
        $problem = match (true) {
            $result === 'paid_after_close' => PaymentNeedsReview::paidAfterClose($order->number, $payment->external_id, $payment->amount),
            $result === 'amount_mismatch' => PaymentNeedsReview::amountMismatch($order->number, $payment->external_id, $invoice->paidAmount ?? $invoice->amount),
            $unconfirmed => PaymentNeedsReview::unconfirmed($order->number, $payment->external_id),
            default => null,
        };
        if ($problem !== null) {
            event($problem);
        }
    }

    public function failed(Throwable $e): void
    {
        app(LoggerInterface::class)->critical('Callback Xendit gagal diproses', ['log_id' => $this->logId, 'reason' => $e::class]);

        $entry = PaymentWebhookLog::query()->find($this->logId);
        if ($entry !== null && $entry->processed_at === null && $entry->reportsPaid()) {
            $number = $entry->payload['external_id'] ?? null;
            event(PaymentNeedsReview::notProcessed(is_string($number) ? $number : '-', $entry->event_id));
        }
    }

    private function paid(PaymentWebhookLog $entry, Payment $payment, PayableOrder $order, GatewayInvoice $invoice, OrderLifecycle $lifecycle, LoggerInterface $log): string
    {
        $reported = $entry->payload['paid_amount'] ?? null;
        $confirmed = $invoice->paidAmount ?? $invoice->amount;

        if (! is_numeric($reported) || (int) $reported !== $payment->amount || $confirmed !== $payment->amount || $payment->amount !== $order->grandTotal->amount) {
            $log->critical('Pembayaran Xendit tidak cocok dengan order', [
                'order' => $order->number, 'invoice' => $payment->external_id,
                'expected' => $order->grandTotal->amount, 'reported' => $reported, 'confirmed' => $confirmed,
            ]);

            return 'amount_mismatch';
        }

        return DB::transaction(function () use ($payment, $order, $invoice, $lifecycle, $log): string {
            // Uang sudah masuk: payment dicatat paid walau link-nya sudah kita matikan.
            $updated = Payment::query()->whereKey($payment->id)->where('status', '!=', 'paid')->update([
                'status' => 'paid',
                'paid_at' => now(),
                'method' => $invoice->method,
                'raw_response' => json_encode($invoice->raw, JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);

            if ($updated === 0) {
                return 'already_paid';
            }

            try {
                $lifecycle->markPaid($order->id, $payment->external_id);
            } catch (InvalidOrderTransition) {
                $log->critical('Pembayaran masuk untuk order yang sudah ditutup, perlu refund', [
                    'order' => $order->number, 'invoice' => $payment->external_id, 'amount' => $payment->amount,
                ]);

                return 'paid_after_close';
            }

            return 'paid';
        });
    }

    private function expired(Payment $payment, PayableOrder $order, OrderLifecycle $lifecycle): string
    {
        Payment::query()->whereKey($payment->id)->where('status', 'pending')->update(['status' => 'expired', 'updated_at' => now()]);

        // Invoice bisa kedaluwarsa lebih dulu (mis. dibuat ulang); order baru ditutup bila waktunya memang habis.
        if ($order->awaitingPayment && $order->paymentExpiresAt->getTimestamp() <= now()->getTimestamp()) {
            try {
                $lifecycle->expire($order->id, 'Invoice Xendit kedaluwarsa');
            } catch (InvalidOrderTransition) {
                // Sudah berubah oleh proses lain.
            }
        }

        return 'expired';
    }

    private function finish(PaymentWebhookLog $entry, ?int $paymentId, string $result): void
    {
        $entry->update(['payment_id' => $paymentId, 'result' => $result, 'processed_at' => now()]);
    }
}
