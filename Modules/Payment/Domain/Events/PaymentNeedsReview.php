<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Uang pembeli mungkin sudah masuk, tetapi sistem tidak bisa menyelesaikannya sendiri; perlu dicek admin. */
final readonly class PaymentNeedsReview implements ShouldDispatchAfterCommit
{
    private function __construct(
        public string $orderNumber,
        public string $invoiceId,
        public ?int $amount,
        public string $problem,
        public string $action,
    ) {}

    public static function paidAfterClose(string $orderNumber, string $invoiceId, int $amount): self
    {
        return new self($orderNumber, $invoiceId, $amount,
            'Pembayaran masuk, tetapi pesanannya sudah dibatalkan atau kedaluwarsa. Barangnya tidak akan dikirim.',
            'Hubungi pembeli, lalu kembalikan uangnya lewat dashboard Xendit.');
    }

    public static function amountMismatch(string $orderNumber, string $invoiceId, int $amount): self
    {
        return new self($orderNumber, $invoiceId, $amount,
            'Jumlah yang dibayar tidak sama dengan total pesanan, jadi pesanan tidak ditandai lunas.',
            'Cek invoice ini di dashboard Xendit, lalu hubungi pembeli.');
    }

    public static function unconfirmed(string $orderNumber, string $invoiceId): self
    {
        return new self($orderNumber, $invoiceId, null,
            'Xendit memberi tahu pesanan ini dibayar, tetapi saat dicek ulang statusnya belum lunas. Pesanan tidak ditandai lunas.',
            'Cek invoice ini di dashboard Xendit. Jangan kirim barang sebelum statusnya PAID.');
    }

    public static function notProcessed(string $orderNumber, string $invoiceId): self
    {
        return new self($orderNumber, $invoiceId, null,
            'Pemberitahuan pembayaran dari Xendit belum berhasil diproses. Sistem masih mencoba lagi setiap 5 menit.',
            'Bila pesanan ini belum lunas dalam 15 menit, cek invoice ini di dashboard Xendit.');
    }
}
