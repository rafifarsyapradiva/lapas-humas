<?php

namespace App\Providers;

use App\Models\SocialLink;
use App\Services\ImageService;
use App\Services\PublicResponsiveImageService;
use App\Services\SiteSettingService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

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

        ViewFacade::composer('layouts.public', static function (View $view): void {
            $view->with('socialLinks', SocialLink::cachedActive());
        });
    }
}
