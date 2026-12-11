<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\Enums;

enum VoucherStatus: string
{
    case Live = 'live';
    case Scheduled = 'scheduled';
    case Ended = 'ended';
    case Exhausted = 'exhausted';
    case Off = 'off';

    public function label(): string
    {
        return match ($this) {
            self::Live => 'Berlaku',
            self::Scheduled => 'Terjadwal',
            self::Ended => 'Berakhir',
            self::Exhausted => 'Kuota habis',
            self::Off => 'Nonaktif',
        };
    }
}
