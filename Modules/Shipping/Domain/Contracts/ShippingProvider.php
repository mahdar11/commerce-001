<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use DateTimeImmutable;
use Modules\Shipping\Domain\Contracts\Exceptions\AwbRejected;
use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;

/**
 * Kurir pengiriman (FSD §6): tarif, resi, dan tracking. Implementasi pertama JNE.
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

    /**
     * Menerbitkan resi (AWB) untuk satu kiriman. Dipanggil hanya dari CreateJneAwbJob, tidak di request HTTP.
     *
     * @throws ShippingUnavailable gangguan sementara atau belum dikonfigurasi; boleh dicoba lagi
     * @throws AwbRejected kurir menolak datanya; mencoba lagi tidak akan berhasil
     */
    public function createShipment(AwbRequest $request): IssuedAwb;

    /**
     * Riwayat dan status terkini satu resi. Dipanggil dari sinkron tracking terjadwal, tidak di request HTTP.
     *
     * @param  DateTimeImmutable  $shippedAt  saat paket diserahkan ke kurir
     *
     * @throws ShippingUnavailable gangguan sementara; dicoba lagi di sinkron berikutnya
     */
    public function track(string $awbNumber, DateTimeImmutable $shippedAt): TrackingResult;
}
