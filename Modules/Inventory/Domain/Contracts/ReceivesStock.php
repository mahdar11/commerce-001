<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

/**
 * Penambahan stok fisik (FSD §2: mutasi `in` di stock ledger), mis. barang masuk dari
 * konveksi atau stok awal.
 */
interface ReceivesStock
{
    /**
     * @param  int  $qty  harus lebih dari 0; selain itu InvalidArgumentException
     * @param  int|null  $adminId  admin yang mencatat, disimpan sebagai referensi mutasi
     * @return int stok fisik (on_hand) setelah penambahan
     */
    public function receive(int $variantId, int $qty, string $note, ?int $adminId = null): int;
}
