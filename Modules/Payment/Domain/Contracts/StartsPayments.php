<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Contracts;

use Modules\Payment\Domain\Contracts\Exceptions\PaymentNotAllowed;
use Modules\Payment\Domain\Contracts\Exceptions\PaymentUnavailable;

/**
 * Link bayar untuk order yang menunggu pembayaran (FSD §5). Invoice aktif dipakai ulang; invoice baru
 * hanya berlaku sampai batas bayar order. Order baru menjadi paid lewat callback, bukan dari sini.
 */
interface StartsPayments
{
    /**
     * @throws PaymentNotAllowed order tidak menunggu pembayaran atau waktunya habis
     * @throws PaymentUnavailable gateway gagal atau belum dikonfigurasi
     */
    public function linkFor(int $orderId): PaymentLink;
}
