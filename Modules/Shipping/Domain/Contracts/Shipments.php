<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use Modules\Shipping\Domain\Contracts\Exceptions\AwbAssignmentRejected;

/** Kiriman per order. Checkout membuka kiriman dengan ongkir yang dipilih (tidak dihitung ulang); Order membaca statusnya. */
interface Shipments
{
    public function open(int $orderId, ShippingQuotes $quotes, ShippingQuote $chosen): void;

    public function forOrder(int $orderId): ?ShipmentSummary;

    /**
     * @param  list<int>  $orderIds
     * @return array<int, ShipmentSummary> dikunci order id
     */
    public function forOrders(array $orderIds): array;

    /**
     * Order yang resinya gagal dibuat otomatis dan belum diisi manual (AC-06).
     *
     * @return list<int>
     */
    public function orderIdsWithFailedAwb(): array;

    /**
     * Resi yang dimasukkan admin (fallback). Resi yang sudah ada tidak ditimpa.
     *
     * @throws AwbAssignmentRejected
     */
    public function assignAwb(int $orderId, string $awbNumber): void;

    /** Paket sudah diserahkan ke kurir. */
    public function markShipped(int $orderId): void;

    /**
     * Riwayat tracking kiriman order ini, terbaru dulu.
     *
     * @return list<TrackingEvent>
     */
    public function trackingFor(int $orderId): array;
}
