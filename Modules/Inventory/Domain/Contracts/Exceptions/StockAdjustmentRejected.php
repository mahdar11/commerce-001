<?php

declare(strict_types=1);

namespace Modules\Inventory\Domain\Contracts\Exceptions;

use RuntimeException;

final class StockAdjustmentRejected extends RuntimeException
{
    public static function belowReserved(int $reserved): self
    {
        return new self("{$reserved} pcs sedang ditahan untuk pesanan yang menunggu pembayaran. Stok fisik tidak boleh kurang dari {$reserved}.");
    }

    public static function changedSinceOpened(int $onHand): self
    {
        return new self("Stok fisik berubah menjadi {$onHand} sejak halaman dibuka. Periksa lagi lalu simpan ulang.");
    }

    public static function unchanged(): self
    {
        return new self('Jumlah hitungan sama dengan stok fisik; tidak ada yang diubah.');
    }

    public static function negative(): self
    {
        return new self('Jumlah hitungan tidak boleh negatif.');
    }
}
