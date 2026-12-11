<?php

declare(strict_types=1);

namespace Modules\Cms\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Cms\Domain\Contracts\PageLinks;
use Modules\Cms\Infrastructure\Services\CachedPageLinks;

/** Konten statis toko (FR-16). */
final class CmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PageLinks::class, CachedPageLinks::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
    }
}
