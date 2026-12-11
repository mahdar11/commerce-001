<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Invoices\OrderInvoices;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Payment\Infrastructure\Models\Payment;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'app.name' => 'Toko Fashion',
        'mail.from.address' => 'halo@tokofashion.test',
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'shipping.shipper' => ['name' => 'Gudang Toko Fashion', 'phone' => '0215550100', 'address' => 'Jl. Kebon Jeruk No. 1', 'city' => 'Jakarta Barat', 'zip' => '11530'],
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Http::fake();
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

/** Order dibayar lewat Xendit (VA BCA) pada 10 Des 2026 10.15 WIB. */
function paidInvoiceOrder(string $method = 'BANK_TRANSFER:BCA', OrderStatus $until = OrderStatus::Paid): Order
{
    $order = deliveredOrder(until: $until);
    $payment = Payment::create([
        'order_id' => $order->id, 'external_id' => 'inv-'.$order->id, 'invoice_url' => 'https://checkout.xendit.test/inv',
        'amount' => $order->grand_total, 'status' => 'pending', 'expires_at' => now()->addDay(),
    ]);
    Payment::query()->whereKey($payment->id)->update(['status' => 'paid', 'method' => $method, 'paid_at' => '2026-12-10 03:15:00']);

    return $order;
}

function invoiceHtml(Order $order): string
{
    return app(OrderInvoices::class)->html($order->refresh());
}

describe('invoice PDF for the buyer (FR-13)', function () {
    it('downloads a PDF of a paid order', function () {
        $order = paidInvoiceOrder();

        $response = $this->actingAs(Customer::findOrFail($order->customer_id), 'web')
            ->get("/account/orders/{$order->ulid}/invoice")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $filename = 'invoice-'.str_replace('/', '-', $order->order_number).'.pdf';
        expect($response->headers->get('Content-Disposition'))->toBe("attachment; filename={$filename}")
            ->and($response->headers->get('Cache-Control'))->toContain('no-store')
            ->and(str_starts_with((string) $response->getContent(), '%PDF-'))->toBeTrue();
    });

    it('shows the shop, the order, the buyer, and how it was paid', function () {
        $order = paidInvoiceOrder();
        $item = $order->items()->sole();

        $html = invoiceHtml($order);

        expect($html)
            ->toContain('Toko Fashion')
            ->toContain('Jl. Kebon Jeruk No. 1, Jakarta Barat 11530')
            ->toContain('halo@tokofashion.test')
            ->toContain($order->order_number)
            ->toContain('10 Desember 2026')
            ->toContain('LUNAS')
            ->toContain('Transfer bank (Virtual Account BCA)')
            ->toContain('10 Desember 2026 10.15 WIB')
            ->toContain('Siti Aminah')
            ->toContain('081234567890')
            ->toContain('Jl. Melawai No. 5')
            ->toContain('Kota Jakarta Selatan, DKI Jakarta 12110')
            ->toContain(e($item->product_name))
            ->toContain(e($item->variant_label))
            ->toContain($item->sku)
            ->toContain('Rp150.000')
            ->toContain('JNE Reguler')
            ->toContain('Rp'.number_format($order->shipping_cost, 0, ',', '.'))
            ->toContain('Rp'.number_format($order->grand_total, 0, ',', '.'))
            ->not->toContain('Diskon')
            ->not->toContain('Asuransi');
    });

    it('keeps the prices the buyer paid when the catalog changes later', function () {
        $order = paidInvoiceOrder();
        ProductVariant::query()->update(['price' => 99_000]);

        expect(invoiceHtml($order))->toContain('Rp150.000')->not->toContain('Rp99.000');
    });

    it('lists discount and insurance only when the order has them', function () {
        $order = paidInvoiceOrder();
        $total = $order->grand_total - 10_000 + 2_500;
        Order::query()->whereKey($order->id)->update(['discount_total' => 10_000, 'insurance_cost' => 2_500, 'grand_total' => $total]);

        expect(invoiceHtml($order))->toContain('Diskon')->toContain('−Rp10.000')->toContain('Asuransi')->toContain('Rp2.500')
            ->toContain('Rp'.number_format($total, 0, ',', '.'));
    });

    it('names each Xendit payment method in plain words', function (string $method, string $label) {
        expect(invoiceHtml(paidInvoiceOrder($method)))->toContain($label);
    })->with([
        'e-wallet' => ['EWALLET:OVO', 'E-wallet OVO'],
        'qris' => ['QR_CODE:QRIS', 'QRIS'],
        'retail outlet' => ['RETAIL_OUTLET:ALFAMART', 'Gerai ALFAMART'],
        'card' => ['CREDIT_CARD', 'Kartu kredit/debit'],
        'unknown' => ['SOMETHING_NEW', 'Pembayaran online (Xendit)'],
    ]);

    it('marks a paid order that was later cancelled', function () {
        $order = paidInvoiceOrder();
        // Pembatalan setelah bayar belum didukung OrderStateMachine; invoice sudah siap untuk itu.
        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Cancelled->value, 'cancelled_at' => now()]);

        expect(invoiceHtml($order))->toContain('DIBATALKAN')->not->toContain('LUNAS');
    });

    it('escapes what the buyer typed', function () {
        $order = paidInvoiceOrder();
        Order::query()->whereKey($order->id)->update(['shipping_address->recipient_name' => '<img src=x onerror=alert(1)>']);

        expect(invoiceHtml($order))->not->toContain('<img src=x')->toContain('&lt;img src=x onerror=alert(1)&gt;');
    });
});

describe('who can download it', function () {
    it('has no invoice before payment', function () {
        [$customer, $order] = checkoutOneGamis(Customer::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test']));

        $this->actingAs($customer, 'web')->get("/account/orders/{$order->ulid}/invoice")->assertNotFound();
        $this->actingAs($customer, 'web')->get("/account/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('order.invoice_url', null));
    });

    it('offers the invoice on the order page once paid', function () {
        $order = paidInvoiceOrder(until: OrderStatus::Shipped);

        $this->actingAs(Customer::findOrFail($order->customer_id), 'web')->get("/account/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('order.invoice_url', "/account/orders/{$order->ulid}/invoice"));
    });

    it('keeps the buyer-only link out of the admin order page', function () {
        $this->seed(AdminRbacSeeder::class);
        $order = paidInvoiceOrder();
        $admin = AdminUser::factory()->withRole(AdminRole::OrderAdmin)->withTwoFactorConfirmed()->create();

        $this->actingAs($admin, 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('order.number', $order->order_number)->missing('order.invoice_url'));
    });

    it("hides other buyers' invoices (AC-08)", function () {
        $order = paidInvoiceOrder();
        $stranger = Customer::factory()->create(['email' => 'lain@example.test']);

        $this->actingAs($stranger, 'web')->get("/account/orders/{$order->ulid}/invoice")->assertNotFound();
    });

    it('sends guests to log in', function () {
        $order = paidInvoiceOrder();
        auth('web')->logout(); // checkout di helper masuk sebagai pembeli

        $this->get("/account/orders/{$order->ulid}/invoice")->assertRedirect('/login');
    });
});
