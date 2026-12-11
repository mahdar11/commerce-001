<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\Contracts;

interface ReleasesOrderVouchers
{
    /** Mengembalikan kuota voucher dari order yang batal dibayar. Aman dipanggil untuk order tanpa voucher atau berulang. */
    public function releaseForOrder(int $orderId): void;
}
