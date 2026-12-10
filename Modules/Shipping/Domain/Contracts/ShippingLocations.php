<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Contracts;

interface ShippingLocations
{
    public function find(int $id): ?LocationSnapshot;

    /**
     * Label kecamatan untuk banyak id sekaligus; id yang tidak ada tidak ikut.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function labels(array $ids): array;
}
