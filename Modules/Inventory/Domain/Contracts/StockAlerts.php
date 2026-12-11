<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts;

/** Stok yang menipis atau habis, untuk dasbor admin. Angkanya sama dengan filter di halaman Stok. */
interface StockAlerts
{
    /** @return array{all: int, low: int, out: int} jumlah varian */
    public function counts(): array;

    /** @return list<array{variant_id: int, product_name: string, label: string, sku: string, available: int}> paling sedikit dulu */
    public function lowest(int $limit): array;
}
