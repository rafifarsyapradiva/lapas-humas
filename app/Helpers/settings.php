<?php

use App\Services\SiteSettingService;

if (! function_exists('site_setting')) {
    /**
     * Ambil nilai pengaturan situs dari cache SiteSettingService.
     */
    function site_setting(string $key, mixed $default = null): mixed
    {
        return app(SiteSettingService::class)->get($key, $default);
    }
}
