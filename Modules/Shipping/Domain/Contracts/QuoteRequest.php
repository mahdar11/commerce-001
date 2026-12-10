<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

/**
 * Permintaan ongkir: kode tujuan JNE dari kecamatan alamat dan berat kiriman (barang + packing) dalam gram.
 * Kode asal adalah milik toko, diambil provider dari config.
 */
final readonly class QuoteRequest
{
    public function __construct(
        public string $destinationCode,
        public int $weightG,
    ) {}

    /** Berat tagihan: dibulatkan ke atas per kg, minimal 1 kg (FSD §4). */
    public function billableKg(): int
    {
        return max(1, (int) ceil($this->weightG / 1000));
    }
}
