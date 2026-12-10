<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

/**
 * Penambahan stok fisik (FSD §2: mutasi `in` di stock ledger), mis. barang masuk dari
 * konveksi atau stok awal.
 */
interface ReceivesStock
{
    /** @param int $qty harus lebih dari 0; selain itu InvalidArgumentException */
    public function receive(int $variantId, int $qty, string $note): void;
}
