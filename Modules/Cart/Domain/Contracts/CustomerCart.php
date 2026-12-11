<?php

declare(strict_types=1);

namespace Modules\Cart\Domain\Contracts;

/**
 * Keranjang milik pembeli yang login, untuk modul Shipping dan Checkout.
 *
 * @phpstan-type CartContentLine array{id: int, variant_id: int, sku: string, product_name: string, product_slug: string, label: string, image_url: string|null, qty: int, unit_price: int, added_unit_price: int, price_changed: bool, line_total: int, available: int, status: string}
 * @phpstan-type CartContents array{items: list<CartContentLine>, subtotal: int, total_weight_g: int, item_count: int, checkout_ready: bool}
 */
interface CustomerCart
{
    public function summary(int $customerId): CartSummary;

    /**
     * Isi keranjang untuk ditampilkan (sama dengan GET /api/v1/cart): harga terbaru dari
     * PriceResolver, stok, dan status tiap baris. Hanya tampilan; checkout menghitung ulang.
     *
     * @return CartContents
     */
    public function contents(int $customerId): array;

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
     * @return int jumlah baris yang benar-benar dikeluarkan; kurang dari yang diminta berarti keranjang berubah
     */
    public function remove(int $customerId, array $variantIds): int;
}
