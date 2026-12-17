<?php

declare(strict_types=1);

namespace Modules\Catalog\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Modules\Catalog\Console\MakeThumbnails;
use Modules\Catalog\Domain\Contracts\CategoryDirectory;
use Modules\Catalog\Domain\Contracts\CategoryMenu;
use Modules\Catalog\Domain\Contracts\PriceResolver;
use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Catalog\Domain\Enums\ActivationRequirement;
use Modules\Catalog\Domain\Exceptions\AttributeValueInUse;
use Modules\Catalog\Domain\Exceptions\BrandInUse;
use Modules\Catalog\Domain\Exceptions\InvalidCategoryChange;
use Modules\Catalog\Domain\Exceptions\InvalidGroupPrice;
use Modules\Catalog\Domain\Exceptions\InvalidProductImage;
use Modules\Catalog\Domain\Exceptions\InvalidStatusTransition;
use Modules\Catalog\Domain\Exceptions\InvalidVariantSelection;
use Modules\Catalog\Domain\Exceptions\ProductCannotBeActivated;
use Modules\Catalog\Domain\Exceptions\SizeChartInUse;
use Modules\Catalog\Domain\Exceptions\VariantCannotBeRemoved;
use Modules\Catalog\Infrastructure\Services\CachedCategoryMenu;
use Modules\Catalog\Infrastructure\Services\EloquentCategoryDirectory;
use Modules\Catalog\Infrastructure\Services\EloquentVariantDirectory;
use Modules\Catalog\Infrastructure\Services\ProductImageUploader;
use Modules\Catalog\Infrastructure\Services\TieredPriceResolver;
use Modules\SharedKernel\Domain\Contracts\ImageSanitizer;

final class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(VariantDirectory::class, EloquentVariantDirectory::class);
        $this->app->bind(PriceResolver::class, TieredPriceResolver::class);
        $this->app->bind(CategoryDirectory::class, EloquentCategoryDirectory::class);
        $this->app->bind(CategoryMenu::class, CachedCategoryMenu::class);
        $this->app->bind(ImageSanitizer::class, ProductImageUploader::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
        $this->loadRoutesFrom(__DIR__.'/../Http/admin.php');

        $this->mapDomainExceptionsToFormErrors();

        if ($this->app->runningInConsole()) {
            $this->commands([MakeThumbnails::class]);
        }

        RateLimiter::for('wishlist', fn (Request $request) => Limit::perMinute(60)->by(
            (string) ($request->user('web')?->getAuthIdentifier() ?? $request->ip()),
        ));
    }

    /**
     * Exception domain dipetakan ke HTTP di sini, bukan di service (skill clean-code):
     * form admin menerima error validasi biasa (redirect back atau 422 JSON).
     */
    private function mapDomainExceptionsToFormErrors(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if (! $handler instanceof Handler) {
                return;
            }

            $handler->renderable(function (ProductCannotBeActivated $e, Request $request) {
                throw ValidationException::withMessages([
                    'activation' => array_map(fn (ActivationRequirement $r) => $r->label(), $e->missing),
                ]);
            });

            $handler->renderable(function (InvalidStatusTransition $e, Request $request) {
                throw ValidationException::withMessages(['activation' => $e->getMessage()]);
            });

            $handler->renderable(function (InvalidVariantSelection $e, Request $request) {
                throw ValidationException::withMessages(['variants' => $e->getMessage()]);
            });

            $handler->renderable(function (VariantCannotBeRemoved $e, Request $request) {
                throw ValidationException::withMessages(['variant' => $e->getMessage()]);
            });

            $handler->renderable(function (InvalidCategoryChange $e, Request $request) {
                throw ValidationException::withMessages([$e->field => $e->getMessage()]);
            });

            $handler->renderable(function (AttributeValueInUse $e, Request $request) {
                throw ValidationException::withMessages(['attribute_value' => $e->getMessage()]);
            });

            $handler->renderable(function (BrandInUse $e, Request $request) {
                throw ValidationException::withMessages(['brand' => $e->getMessage()]);
            });

            $handler->renderable(function (SizeChartInUse $e, Request $request) {
                throw ValidationException::withMessages(['size_chart' => $e->getMessage()]);
            });

            $handler->renderable(function (InvalidGroupPrice $e, Request $request) {
                throw ValidationException::withMessages([$e->field => $e->getMessage()]);
            });

            $handler->renderable(function (InvalidProductImage $e, Request $request) {
                throw ValidationException::withMessages(['image' => $e->getMessage()]);
            });
        });
    }
}
