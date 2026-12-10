<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Data satu resi untuk kurir (FSD §6, generatecnote). Semua nilai sudah dari snapshot server:
 * layanan dan kode asal/tujuan dari shipments, penerima dari alamat di order.
 */
final readonly class AwbRequest
{
    public function __construct(
        public string $orderNumber,
        public string $originCode,
        public string $destinationCode,
        public string $service,
        public int $weightG,
        public int $qty,
        public Money $goodsValue,
        public bool $insured,
        public string $receiverName,
        public string $receiverPhone,
        /** Jalan, nomor rumah, RT/RW. */
        public string $receiverAddress,
        public string $receiverDistrict,
        public string $receiverCity,
        public string $receiverZip,
    ) {}

    /** Berat tagihan kurir: dibulatkan ke atas per kg, minimal 1 kg (sama dengan saat tarif dihitung). */
    public function billableKg(): int
    {
        return max(1, (int) ceil($this->weightG / 1000));
    }
}
