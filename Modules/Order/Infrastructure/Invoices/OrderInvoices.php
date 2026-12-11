<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Invoices;

use DateTimeInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Carbon;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Payment\Domain\Contracts\PaymentReceipts;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Domain\Contracts\Shipments;

/**
 * Invoice PDF A4 untuk pembeli (FR-13). Semua angka berasal dari snapshot order saat checkout,
 * bukan dari katalog, sehingga invoice tetap sama walau harga produk berubah. Nomor invoice
 * sama dengan nomor order (INV/YYYYMMDD/XXXXXX).
 */
final class OrderInvoices
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly PaymentReceipts $receipts,
        private readonly Shipments $shipments,
        private readonly Repository $config,
        private readonly ViewFactory $view,
    ) {}

    /** Invoice hanya ada untuk order yang pernah dibayar. */
    public function available(Order $order): bool
    {
        return $order->paid_at !== null;
    }

    public function filename(Order $order): string
    {
        return 'invoice-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $order->order_number).'.pdf';
    }

    public function html(Order $order): string
    {
        return $this->view->make('order::invoice', ['invoice' => $this->data($order)])->render();
    }

    public function pdf(Order $order): string
    {
        // Tanpa akses jaringan, PHP, atau JavaScript: alamat dan catatan berasal dari input pembeli.
        $dompdf = new Dompdf(new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
        ]));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($this->html($order), 'UTF-8');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function data(Order $order): InvoiceData
    {
        $order->loadMissing('items');
        $receipt = $this->receipts->paidFor($order->id);
        $paidAt = $receipt->paidAt ?? $order->paid_at;
        $address = $order->shipping_address;
        $text = fn (string $key): string => is_scalar($address[$key] ?? null) ? trim((string) $address[$key]) : '';
        $shipment = $this->shipments->forOrder($order->id);

        return new InvoiceData(
            number: $order->order_number,
            orderDate: $this->date($order->created_at),
            cancelled: $order->status === OrderStatus::Cancelled,
            paidAt: $paidAt === null ? null : $this->dateTime($paidAt),
            paymentMethod: $receipt?->methodLabel(),
            seller: $this->seller(),
            recipient: [
                'name' => $text('recipient_name'),
                'phone' => $text('phone'),
                'address' => $text('address_line'),
                'district' => $text('district'),
                'area' => trim(implode(', ', array_filter([$text('city'), $text('province')])).' '.$text('postal_code')),
            ],
            lines: $this->lines($order),
            subtotal: Money::of($order->subtotal)->format(),
            discount: $order->discount_total > 0 ? Money::of($order->discount_total)->format() : null,
            shippingLabel: $shipment === null ? 'Ongkir' : "Ongkir {$shipment->serviceName}",
            shipping: Money::of($order->shipping_cost)->format(),
            insurance: $order->insurance_cost > 0 ? Money::of($order->insurance_cost)->format() : null,
            total: Money::of($order->grand_total)->format(),
            notes: $order->notes !== null && trim($order->notes) !== '' ? trim($order->notes) : null,
        );
    }

    /** @return list<array{name: string, variant: string, sku: string, qty: int, unit_price: string, line_total: string, reseller: bool}> */
    private function lines(Order $order): array
    {
        $lines = [];
        foreach ($order->items as $item) {
            $lines[] = [
                'name' => $item->product_name,
                'variant' => $item->variant_label,
                'sku' => $item->sku,
                'qty' => $item->qty,
                'unit_price' => Money::of($item->unit_price)->format(),
                'line_total' => Money::of($item->line_total)->format(),
                'reseller' => $item->price_group === 'reseller',
            ];
        }

        return $lines;
    }

    /** @return array{name: string, address: string, phone: string, email: string} */
    private function seller(): array
    {
        $value = fn (string $key): string => is_string($this->config->get($key)) ? trim((string) $this->config->get($key)) : '';
        $street = $value('shipping.shipper.address');
        $city = trim($value('shipping.shipper.city').' '.$value('shipping.shipper.zip'));

        return [
            'name' => $value('app.name'),
            'address' => implode(', ', array_filter([$street, $city])),
            'phone' => $value('shipping.shipper.phone'),
            'email' => $value('mail.from.address'),
        ];
    }

    private function date(DateTimeInterface $at): string
    {
        return $this->wib($at)->translatedFormat('j F Y');
    }

    private function dateTime(DateTimeInterface $at): string
    {
        return $this->wib($at)->translatedFormat('j F Y H.i').' WIB';
    }

    private function wib(DateTimeInterface $at): Carbon
    {
        $local = Carbon::instance($at)->setTimezone(self::TIMEZONE);
        $local->locale('id');

        return $local;
    }
}
