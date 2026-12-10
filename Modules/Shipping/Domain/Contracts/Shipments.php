<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

/** Kiriman per order. Checkout membuka kiriman dengan ongkir yang dipilih (tidak dihitung ulang); Order membaca statusnya. */
interface Shipments
{
    public function open(int $orderId, ShippingQuotes $quotes, ShippingQuote $chosen): void;

    public function forOrder(int $orderId): ?ShipmentSummary;
}
