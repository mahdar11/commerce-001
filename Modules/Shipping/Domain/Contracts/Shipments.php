<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

/** Kontrak untuk Checkout: menyimpan layanan dan ongkir yang dipilih; tidak dihitung ulang setelah order dibuat. */
interface Shipments
{
    public function open(int $orderId, ShippingQuotes $quotes, ShippingQuote $chosen): void;
}
