<?php

namespace App\Providers;

use App\Services\ImageService;
use App\Services\PublicResponsiveImageService;
use App\Services\SiteSettingService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SiteSettingService::class);
        $this->app->singleton(PublicResponsiveImageService::class);
        $this->app->singleton(ImageService::class, function ($app): ImageService {
            return new ImageService(
                siteSettingService: $app->make(SiteSettingService::class),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('components.editorial-pagination');
    }
}
