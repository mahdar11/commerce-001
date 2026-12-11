<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use Modules\SharedKernel\Domain\ValueObjects\Money;

final readonly class SalesTotals
{
    public function __construct(
        public int $orders,
        public int $units,
        /** Harga barang sebelum diskon voucher. */
        public Money $goods,
        public Money $discount,
        public Money $shipping,
        /** Uang yang dibayar pembeli: barang − diskon + ongkir + asuransi. */
        public Money $received,
    ) {}

    /** Penjualan bersih: harga barang setelah diskon, tanpa ongkir. */
    public function net(): Money
    {
        return $this->goods->minus($this->discount);
    }
}
