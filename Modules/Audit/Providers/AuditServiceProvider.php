<?php

declare(strict_types=1);

namespace Modules\Audit\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\ServiceProvider;
use Modules\Audit\Console\PruneActivityLogs;
use Modules\Audit\Http\Middleware\RecordAdminActivity;

/** Audit log aktivitas admin (FR-20). */
final class AuditServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/admin.php');

        // Grup web membungkus middleware route (auth, izin), jadi penolakan 403 ikut tercatat.
        // Lewat Kernel, bukan Router: Kernel menyalin ulang grup middleware ke router saat menangani request.
        $this->app->make(HttpKernel::class)->appendMiddlewareToGroup('web', RecordAdminActivity::class);

        if ($this->app->runningInConsole()) {
            $this->commands([PruneActivityLogs::class]);

            $this->app->booted(function (): void {
                $this->app->make(Schedule::class)->command('audit:prune')->dailyAt('02:30')->withoutOverlapping();
            });
        }
    }
}
