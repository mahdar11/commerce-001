<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use Modules\Shipping\Domain\Contracts\Exceptions\LabelUnavailable;

/** Label pengiriman A6 untuk ditempel di paket (FSD §6, FR-12). */
interface ShippingLabels
{
    /**
     * Satu PDF, satu halaman A6 per order, urut sesuai $orderIds. Semua order harus bisa dicetak;
     * bila ada yang tidak, tidak ada yang dicetak.
     *
     * @param  non-empty-list<int>  $orderIds
     *
     * @throws LabelUnavailable
     */
    public function pdf(array $orderIds): ShippingLabelPdf;
}
