<?php

declare(strict_types=1);

namespace Modules\Cart\Domain\Contracts;

/** Keranjang pengunjung yang sedang membuka halaman, tamu maupun pembeli yang login. */
interface CurrentCart
{
    /** Jumlah seluruh barang (qty) di keranjang, termasuk yang stoknya sedang habis. */
    public function pieces(): int;
}
