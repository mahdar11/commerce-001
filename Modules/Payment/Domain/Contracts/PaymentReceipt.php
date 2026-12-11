<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Contracts;

use DateTimeImmutable;

/** Pembayaran yang sudah lunas untuk satu order, dalam bentuk yang bisa ditampilkan ke pembeli. */
final readonly class PaymentReceipt
{
    public function __construct(
        /** `payment_method:payment_channel` dari Xendit, mis. BANK_TRANSFER:BCA; null bila tidak dikirim. */
        public ?string $method,
        public DateTimeImmutable $paidAt,
    ) {}

    /** Nama metode untuk pembeli dari `payment_method` dan `payment_channel` Xendit. */
    public function methodLabel(): string
    {
        [$group, $channel] = array_pad(explode(':', (string) $this->method, 2), 2, '');
        $channel = trim(str_replace('_', ' ', $channel));

        return match (strtoupper($group)) {
            'BANK_TRANSFER' => $channel === '' ? 'Transfer bank (Virtual Account)' : "Transfer bank (Virtual Account {$channel})",
            'EWALLET' => trim("E-wallet {$channel}"),
            'QR_CODE' => 'QRIS',
            'RETAIL_OUTLET' => trim("Gerai {$channel}"),
            'CREDIT_CARD' => 'Kartu kredit/debit',
            'DIRECT_DEBIT' => trim("Direct debit {$channel}"),
            'PAYLATER' => trim("PayLater {$channel}"),
            default => 'Pembayaran online (Xendit)',
        };
    }
}
