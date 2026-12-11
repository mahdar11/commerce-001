<?php

declare(strict_types=1);

namespace Modules\Audit\Console;

use Illuminate\Console\Command;
use Modules\Audit\Infrastructure\Models\ActivityLog;

/** ERD: retensi audit log 1 tahun. Trigger database hanya mengizinkan hapus untuk catatan setua itu. */
final class PruneActivityLogs extends Command
{
    public const RETENTION_DAYS = 365;

    protected $signature = 'audit:prune';

    protected $description = 'Hapus catatan audit yang melewati masa retensi';

    public function handle(): int
    {
        $deleted = ActivityLog::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS))->delete();

        $this->info("{$deleted} catatan audit lebih dari ".self::RETENTION_DAYS.' hari dihapus.');

        return self::SUCCESS;
    }
}
