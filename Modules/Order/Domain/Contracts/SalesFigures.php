<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Contracts;

use DateTimeInterface;

/**
 * Angka penjualan untuk modul Report (FR-17). Yang dihitung hanya order yang sudah dibayar dan
 * tidak dibatalkan, menurut waktu bayarnya: $from ikut, $until tidak.
 */
interface SalesFigures
{
    public function totals(DateTimeInterface $from, DateTimeInterface $until): SalesTotals;

    /** @return array<string, DailySales> dikunci tanggal Y-m-d di zona waktu $timezone; hari tanpa penjualan tidak ikut */
    public function byDay(DateTimeInterface $from, DateTimeInterface $until, string $timezone): array;

    /** @return array<int, VariantSales> dikunci variant id */
    public function byVariant(DateTimeInterface $from, DateTimeInterface $until): array;

    /** @return iterable<SoldOrder> terlama dulu; dibaca bertahap agar periode panjang tidak menghabiskan memori */
    public function orders(DateTimeInterface $from, DateTimeInterface $until): iterable;
}
