<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

/** Jumlah pesanan yang menunggu tindakan admin; sama dengan angka di tab halaman Pesanan. */
interface OrderWorkload
{
    /** @return array{to_process: int, awb_failed: int, complaints: int, delivery_failed: int} */
    public function counts(): array;
}
