<?php

declare(strict_types=1);

namespace Modules\Cms\Domain\Enums;

enum BannerStatus: string
{
    case Live = 'live';
    case Scheduled = 'scheduled';
    case Ended = 'ended';
    case Off = 'off';

    public function label(): string
    {
        return match ($this) {
            self::Live => 'Tayang',
            self::Scheduled => 'Terjadwal',
            self::Ended => 'Selesai',
            self::Off => 'Nonaktif',
        };
    }
}
