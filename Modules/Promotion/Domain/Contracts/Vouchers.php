<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\Contracts;

use Modules\Promotion\Domain\Contracts\Exceptions\VoucherRejected;

/** Pemakaian voucher di checkout (FR-14). */
interface Vouchers
{
    /**
     * Memeriksa kode dan menghitung potongannya. Belum memakai kuota.
     *
     * @param  list<VoucherLine>  $lines
     *
     * @throws VoucherRejected
     */
    public function discountFor(string $code, int $customerId, array $lines): VoucherDiscount;

    /**
     * Memakai satu kuota voucher untuk order. Panggil di dalam transaksi pembuatan order: kuota dan
     * batas per pembeli diperiksa ulang di sini, karena checkout lain bisa mendahului (T5).
     *
     * @throws VoucherRejected
     */
    public function redeem(VoucherDiscount $discount, int $customerId, int $orderId): void;
}
