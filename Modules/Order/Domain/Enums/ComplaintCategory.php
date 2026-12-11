<?php

declare(strict_types=1);

namespace Modules\Order\Domain\Enums;

enum ComplaintCategory: string
{
    case NotReceived = 'not_received';
    case WrongSize = 'wrong_size';
    case WrongItem = 'wrong_item';
    case Damaged = 'damaged';
    case MissingItem = 'missing_item';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NotReceived => 'Paket belum saya terima',
            self::WrongSize => 'Ukuran tidak sesuai pesanan',
            self::WrongItem => 'Barang, warna, atau model berbeda',
            self::Damaged => 'Barang rusak atau cacat',
            self::MissingItem => 'Jumlah barang kurang',
            self::Other => 'Lainnya',
        };
    }
}
