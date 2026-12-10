<?php

declare(strict_types=1);

namespace Modules\Customer\Domain\Enums;

/**
 * Status pengajuan reseller (FSD §12): pending → approved | rejected; approved → revoked.
 */
enum ResellerApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'ditinjau',
            self::Approved => 'disetujui',
            self::Rejected => 'ditolak',
            self::Revoked => 'dicabut',
        };
    }

    public function canBecome(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Approved, self::Rejected], true),
            self::Approved => $next === self::Revoked,
            default => false,
        };
    }
}
