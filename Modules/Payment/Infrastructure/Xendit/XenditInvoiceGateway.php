<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Xendit;

use DateTimeImmutable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Modules\Order\Domain\Contracts\PayableLine;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentUnavailable;
use Modules\Payment\Domain\Gateway\GatewayInvoice;
use Modules\Payment\Domain\Gateway\InvoiceRequest;
use Modules\Payment\Domain\Gateway\PaymentGateway;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Xendit Invoice API: POST /v2/invoices dengan Basic Auth (secret key sebagai username).
 * Tidak di-retry otomatis: POST yang diulang bisa membuat invoice ganda.
 */
final class XenditInvoiceGateway implements PaymentGateway
{
    public function __construct(
        private readonly Config $config,
        private readonly Http $http,
        private readonly LoggerInterface $log,
    ) {}

    public function createInvoice(InvoiceRequest $request): GatewayInvoice
    {
        $order = $request->order;
        $context = ['order' => $order->number];

        try {
            $response = $this->client()->post('/v2/invoices', [
                'external_id' => $order->number,
                'amount' => $order->grandTotal->amount,
                'currency' => 'IDR',
                'description' => "Pembayaran pesanan {$order->number}",
                'invoice_duration' => $request->durationSeconds,
                'payer_email' => $request->payerEmail,
                'customer' => ['given_names' => $request->payerName, 'email' => $request->payerEmail],
                'items' => array_map(fn (PayableLine $line) => [
                    'name' => mb_substr($line->name, 0, 255),
                    'quantity' => $line->qty,
                    'price' => $line->unitPrice->amount,
                ], $order->lines),
                'fees' => $this->fees($request),
                'success_redirect_url' => $request->returnUrl,
                'failure_redirect_url' => $request->returnUrl,
            ])->throw();
        } catch (ConnectionException|RequestException $e) {
            // Jangan log pesan exception: bisa memuat header Authorization.
            $this->log->warning('Xendit create invoice gagal', [...$context, 'reason' => $e::class,
                'status' => $e instanceof RequestException ? $e->response->status() : null]);

            throw PaymentUnavailable::gateway();
        }

        try {
            return $this->toInvoice((array) $response->json());
        } catch (Throwable) {
            $this->log->warning('Xendit create invoice gagal', [...$context, 'reason' => 'respons tidak dikenali', 'status' => $response->status()]);

            throw PaymentUnavailable::gateway();
        }
    }

    /**
     * @return list<array{type: string, value: int}>
     */
    private function fees(InvoiceRequest $request): array
    {
        $fees = [['type' => 'Ongkos kirim', 'value' => $request->order->shippingCost->amount]];

        if ($request->order->discountTotal->amount > 0) {
            $fees[] = ['type' => 'Diskon', 'value' => -$request->order->discountTotal->amount];
        }

        return $fees;
    }

    /**
     * @param  array<mixed>  $body
     */
    private function toInvoice(array $body): GatewayInvoice
    {
        foreach (['id', 'invoice_url', 'status', 'expiry_date'] as $field) {
            if (! isset($body[$field]) || ! is_string($body[$field]) || $body[$field] === '') {
                throw new \UnexpectedValueException("Field {$field} tidak ada.");
            }
        }

        /** @var array<string, mixed> $body */
        return new GatewayInvoice(
            (string) $body['id'],
            (string) $body['invoice_url'],
            (string) $body['status'],
            is_numeric($body['amount'] ?? null) ? (int) $body['amount'] : 0,
            new DateTimeImmutable((string) $body['expiry_date']),
            $body,
        );
    }

    private function client(): PendingRequest
    {
        $secret = $this->config->get('services.xendit.secret_key');

        if (! is_string($secret) || trim($secret) === '') {
            $this->log->warning('Xendit belum dikonfigurasi', ['missing' => 'secret_key']);

            throw PaymentUnavailable::gateway();
        }

        return $this->http->baseUrl((string) $this->config->get('services.xendit.base_url'))
            ->withBasicAuth(trim($secret), '')
            ->acceptJson()
            ->asJson()
            ->timeout((int) $this->config->get('services.xendit.timeout', 10));
    }
}
