<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

/**
 * Mengurangi stok permanen untuk order yang sudah dibayar (aturan 3 di CLAUDE.md): on_hand dan
 * reserved turun sebesar qty reservasi, reservasi menjadi committed, ledger "out".
 */
interface CommitsOrderReservations
{
    /**
     * Idempoten: hanya reservasi aktif yang diproses.
     *
     * @return int jumlah reservasi yang di-commit
     */
    public function commitForOrder(int $orderId): int;
}
