<?php

declare(strict_types=1);

namespace Modules\Cart\Domain\Contracts;

/** Keranjang milik pembeli yang login, untuk modul Shipping dan Checkout. */
interface CustomerCart
{
    public function summary(int $customerId): CartSummary;

    /**
     * Semua baris keranjang, urut waktu masuk. Harga sengaja tidak ada: pakai PriceResolver.
     *
     * @return list<CartLine>
     */
    public function lines(int $customerId): array;

    /**
     * Mengeluarkan varian yang sudah dipesan dari keranjang.
     *
     * @param  list<int>  $variantIds
     */
    public function remove(int $customerId, array $variantIds): void;
}
