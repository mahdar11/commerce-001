<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

/** Data order untuk membuat resi: penerima dari snapshot alamat saat checkout, nilai barang, jumlah. */
final readonly class ShippableOrder
{
    public function __construct(
        public int $id,
        public string $number,
        /** Sudah dibayar dan belum dikirim/dibatalkan: hanya order seperti ini yang dibuatkan resi. */
        public bool $readyToShip,
        public string $recipientName,
        public string $phone,
        public string $addressLine,
        public string $district,
        public string $city,
        public string $postalCode,
        /** Nilai barang setelah diskon, tanpa ongkir. */
        public Money $goodsValue,
        public int $itemQty,
        public bool $insured,
    ) {}
}
