<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

use Modules\Shipping\Domain\Contracts\Exceptions\ShippingUnavailable;

/**
 * Ongkir ke satu kecamatan untuk berat barang tertentu (FSD §3, §6). Berat packing ditambahkan di sini,
 * kode tujuan diambil dari kecamatan, tidak pernah dari input pembeli.
 */
interface ShippingQuoter
{
    /**
     * @throws ShippingUnavailable
     */
    public function quote(int $shippingLocationId, int $itemsWeightG): ShippingQuotes;
}
