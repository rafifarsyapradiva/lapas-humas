<?php

use App\Services\SiteSettingService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (! function_exists('site_setting')) {
    /**
     * Ambil nilai pengaturan situs dari cache SiteSettingService.
     */
    function site_setting(string $key, mixed $default = null): mixed
    {
        return app(SiteSettingService::class)->get($key, $default);
    }
}

if (! function_exists('site_logo_url')) {
    /**
     * Ambil URL logo situs aktif (dari pengaturan admin atau default bawaan).
     */
    function site_logo_url(): string
    {
        $path = trim((string) site_setting('site_logo_path', ''));

        if ($path !== '') {
            if (Str::startsWith($path, ['http://', 'https://'])) {
                return $path;
            }

            $diskUrl = Storage::disk((string) config('media.disk', 'public'))->url(ltrim($path, '/'));

            return Str::startsWith($diskUrl, ['http://', 'https://']) ? $diskUrl : url($diskUrl);
        }

        return asset('images/logo-lapas-perempuan.png');
    }
}
