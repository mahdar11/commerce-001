<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Invoices;

/**
 * Isi invoice yang sudah diformat untuk template. Nominal sudah berupa teks rupiah.
 *
 * @phpstan-type InvoiceLine array{name: string, variant: string, sku: string, qty: int, unit_price: string, line_total: string, reseller: bool}
 */
final readonly class InvoiceData
{
    /**
     * @param  array{name: string, address: string, phone: string, email: string}  $seller
     * @param  array{name: string, phone: string, address: string, district: string, area: string}  $recipient
     * @param  list<InvoiceLine>  $lines
     */
    public function __construct(
        public string $number,
        public string $orderDate,
        public bool $cancelled,
        public ?string $paidAt,
        public ?string $paymentMethod,
        public array $seller,
        public array $recipient,
        public array $lines,
        public string $subtotal,
        public ?string $discount,
        public string $shippingLabel,
        public string $shipping,
        public ?string $insurance,
        public string $total,
        public ?string $notes,
    ) {}
}
