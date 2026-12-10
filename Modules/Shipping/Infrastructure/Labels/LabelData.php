<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Labels;

/** Isi satu label A6. Ukuran barcode dalam milimeter. */
final readonly class LabelData
{
    /**
     * @param  array{name: string, phone: string, address: string, city: string, zip: string}  $shipper
     * @param  list<array{x: float, w: float}>  $bars  batang hitam Code128, posisi dari kiri
     */
    public function __construct(
        public string $awbNumber,
        public string $orderNumber,
        public string $serviceName,
        public string $destinationCode,
        public string $recipientName,
        public string $recipientPhone,
        public string $recipientAddress,
        public string $recipientArea,
        public array $shipper,
        public string $contents,
        public int $itemQty,
        public string $weight,
        public bool $insured,
        public array $bars,
        public float $barcodeWidth,
        /** Nama atau alamat panjang: huruf diperkecil agar tetap satu halaman A6. */
        public bool $compact = false,
    ) {}
}
