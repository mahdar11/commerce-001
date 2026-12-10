<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;

/**
 * Kurir pengiriman (FSD §6). Implementasi pertama JNE; createShipment() dan track() menyusul
 * bersama alur resi.
 */
interface ShippingProvider
{
    /**
     * Layanan dari whitelist yang punya tarif ke tujuan, termurah dulu. Kosong bila tidak ada layanan.
     *
     * @return list<ShippingQuote>
     *
     * @throws ShippingUnavailable bila tarif tidak bisa diambil (checkout harus diblokir, bukan ditebak)
     */
    public function quote(QuoteRequest $request): array;

    /**
     * Kode asal kiriman (gudang toko), untuk snapshot shipments.
     *
     * @throws ShippingUnavailable bila kurir belum dikonfigurasi
     */
    public function originCode(): string;
}
