<?php

declare(strict_types=1);

namespace Modules\Report\Providers;

use Illuminate\Support\ServiceProvider;

/** Dasbor dan laporan (FR-17). Hanya membaca lewat kontrak modul lain; tidak punya tabel sendiri. */
final class ReportServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
    }
}
