<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

/**
 * Kontrak publik Order untuk Checkout: membuat order pending_payment beserta riwayat status pertama.
 * Reservasi stok dan pembayaran diurus pemanggil dalam transaksi yang sama.
 */
interface PlacesOrders
{
    public function place(NewOrder $order): PlacedOrder;
}
