<?php

declare(strict_types=1);

namespace Modules\Audit\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;

/**
 * Batas simpan log aplikasi sesuai kebijakan privasi. Rotasi harian Laravel membatasi jumlah file,
 * bukan umurnya, jadi file lama dihapus di sini. Job gagal ikut dihapus: isinya bisa memuat email pembeli.
 */
final class PruneApplicationLogs extends Command
{
    public const RETENTION_DAYS = 90;

    protected $signature = 'logs:prune';

    protected $description = 'Hapus log aplikasi dan job gagal yang lebih lama dari batas simpan';

    public function handle(Filesystem $files, Repository $config): int
    {
        $cutoff = now()->subDays(self::RETENTION_DAYS)->getTimestamp();
        $directory = dirname((string) $config->get('logging.channels.daily.path'));
        $deleted = 0;

        foreach ($files->glob($directory.'/*.log') as $path) {
            if ($files->lastModified($path) < $cutoff && $files->delete($path)) {
                $deleted++;
            }
        }
        $this->info("{$deleted} file log dihapus.");

        return $this->call('queue:prune-failed', ['--hours' => self::RETENTION_DAYS * 24]);
    }
}
