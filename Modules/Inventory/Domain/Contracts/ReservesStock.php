<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

use Illuminate\Support\Carbon;

/**
 * Kontrak publik Inventory untuk modul Checkout/Order (AC-01).
 */
interface ReservesStock
{
    /**
     * Menahan stok untuk order secara atomik: semua baris berhasil, atau tidak ada yang ditahan.
     *
     * @param  list<StockLine>  $lines
     *
     * @throws Exceptions\InsufficientStock
     */
    public function reserve(int $orderId, array $lines, Carbon $expiresAt): void;
}
