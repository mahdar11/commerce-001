<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Order\Infrastructure\Models\Order;

const XENDIT_INVOICES = 'https://api.xendit.test/v2/invoices';

function xenditInvoiceJson(): array
{
    return json_decode((string) file_get_contents(base_path('Modules/Payment/Tests/Fixtures/xendit/invoice-pending.json')), true);
}

/** Xendit sempat gagal (503), lalu pulih dan membalas invoice PENDING. */
function fakeXenditDownThenUp(): void
{
    Http::fakeSequence(XENDIT_INVOICES)
        ->push(['error_code' => 'SERVER_ERROR'], 503)
        ->push(xenditInvoiceJson());
}

/**
 * Xendit palsu: membuat invoice PENDING, konfirmasi GET /v2/invoices/{id} dengan status $confirmStatus,
 * dan expire invoice. $confirmStatus 'DOWN' = konfirmasi gagal (503).
 */
function fakeXenditInvoice(string $id = '6761f0a8c2b9a1d4e8f0a001', string $confirmStatus = 'PAID', int $paidAmount = 162_000): void
{
    Http::fake([
        XENDIT_INVOICES => function (Request $request) use ($id) {
            return Http::response([
                ...xenditInvoiceJson(),
                'id' => $id,
                'external_id' => $request['external_id'],
                'amount' => $request['amount'],
                'invoice_url' => "https://checkout-staging.xendit.co/web/{$id}",
            ]);
        },
        XENDIT_INVOICES.'/*' => $confirmStatus === 'DOWN'
            ? Http::response(['error_code' => 'SERVER_ERROR'], 503)
            : Http::response([
                ...xenditInvoiceJson(),
                'id' => $id,
                'status' => $confirmStatus,
                'amount' => 162_000,
                'paid_amount' => $paidAmount,
                'payment_method' => 'BANK_TRANSFER',
                'payment_channel' => 'BCA',
            ]),
        'https://api.xendit.test/invoices/*/expire!' => Http::response([...xenditInvoiceJson(), 'id' => $id, 'status' => 'EXPIRED']),
    ]);
}

/** Isi callback invoice Xendit untuk order (FSD §5). */
function xenditCallback(Order $order, string $status = 'PAID', array $overrides = []): array
{
    return [
        'id' => '6761f0a8c2b9a1d4e8f0a001',
        'external_id' => $order->order_number,
        'user_id' => '5f0f0e8c2b9a1d4e8f0a0000',
        'is_high' => false,
        'payment_method' => 'BANK_TRANSFER',
        'status' => $status,
        'merchant_name' => 'Toko Fashion',
        'amount' => 162_000,
        'paid_amount' => 162_000,
        'bank_code' => 'BCA',
        'paid_at' => '2026-12-10T03:20:00.000Z',
        'payer_email' => 'siti@example.test',
        'description' => "Pembayaran pesanan {$order->order_number}",
        'currency' => 'IDR',
        'payment_channel' => 'BCA',
        'updated' => '2026-12-10T03:20:00.000Z',
        'created' => '2026-12-10T03:00:00.000Z',
        ...$overrides,
    ];
}

/** Pembeli dengan satu gamis Rp150.000 di keranjang; ongkir REG flat Rp12.000. */
function checkoutOneGamis(?Customer $customer = null): array
{
    [$customer, $address] = buyerWithAddress($customer ?? Customer::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test']));
    addToCart($customer, sellableVariant(price: 150_000), 1);

    $response = checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])->assertCreated();

    return [$customer, Order::where('ulid', $response->json('data.ulid'))->sole(), $response];
}
