<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Contracts;

use Modules\Customer\Domain\Contracts\Exceptions\WishlistFull;

/**
 * Produk yang disimpan pembeli (FR-03). Modul ini hanya menyimpan id produk; Catalog yang tahu
 * slug, harga, dan apakah produk masih dijual.
 */
interface Wishlists
{
    /** Batas produk per pembeli, agar satu akun tidak bisa menggelembungkan tabel. */
    public const LIMIT = 100;

    /** @return list<int> id produk, terakhir disimpan dulu */
    public function productIds(int $customerId): array;

    public function has(int $customerId, int $productId): bool;

    /**
     * Idempoten: produk yang sudah ada tidak ditambah lagi.
     *
     * @return bool true bila baru disimpan
     *
     * @throws WishlistFull
     */
    public function add(int $customerId, int $productId): bool;

    public function remove(int $customerId, int $productId): void;

    public function count(int $customerId): int;
}
