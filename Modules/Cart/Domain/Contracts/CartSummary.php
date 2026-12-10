<?php

declare(strict_types=1);

namespace Modules\Cart\Domain\Contracts;

/**
 * Ringkasan keranjang pembeli dari harga dan stok terbaru. Subtotal, berat, dan jumlah barang
 * hanya menghitung baris yang bisa dibeli; checkoutReady false bila ada baris bermasalah.
 */
final readonly class CartSummary
{
    public function __construct(
        public int $subtotal,
        public int $weightG,
        public int $itemCount,
        public bool $checkoutReady,
    ) {}

    public function isEmpty(): bool
    {
        return $this->itemCount === 0;
    }
}
