<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

/** Kontrak untuk modul Shipping (pembuatan resi). */
interface ShippableOrders
{
    public function find(int $orderId): ?ShippableOrder;
}
