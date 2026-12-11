<?php

declare(strict_types=1);

namespace Modules\Promotion\Domain\Enums;

enum VoucherType: string
{
    case Fixed = 'fixed';
    case Percent = 'percent';
}
