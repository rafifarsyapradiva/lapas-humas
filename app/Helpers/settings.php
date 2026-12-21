<?php

use App\Services\PublicResponsiveImageService;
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

if (! function_exists('public_logo_url')) {
    /**
     * Ambil URL logo publik teroptimasi (WebP ringan bila menggunakan logo bawaan).
     */
    function public_logo_url(): string
    {
        $path = trim((string) site_setting('site_logo_path', ''));

        if ($path !== '') {
            return site_logo_url();
        }

        if (is_file(public_path('images/logo-lapas-perempuan.webp'))) {
            return asset('images/logo-lapas-perempuan.webp');
        }

        return asset('images/logo-lapas-perempuan.png');
    }
}

if (! function_exists('public_logo_srcset')) {
    /**
     * Ambil srcset logo publik teroptimasi (1x/2x) bila menggunakan logo bawaan.
     */
    function public_logo_srcset(): ?string
    {
        $path = trim((string) site_setting('site_logo_path', ''));

        if ($path !== '') {
            return null;
        }

        if (
            is_file(public_path('images/logo-lapas-perempuan-140.webp'))
            && is_file(public_path('images/logo-lapas-perempuan.webp'))
        ) {
            return asset('images/logo-lapas-perempuan-140.webp').' 140w, '.asset('images/logo-lapas-perempuan.webp').' 280w';
        }

        return null;
    }
}

if (! function_exists('public_favicon_url')) {
    /**
     * Ambil URL favicon PNG ringan khusus halaman publik.
     */
    function public_favicon_url(): string
    {
        if (is_file(public_path('images/favicon-64.png'))) {
            return asset('images/favicon-64.png');
        }

        return asset('images/logo-lapas-perempuan.png');
    }
}

if (! function_exists('public_image_srcset')) {
    /**
     * Bangun atribut srcset WebP responsif untuk URL media publik lokal.
     *
     * @param  list<int>  $widths
     */
    function public_image_srcset(?string $url, array $widths = [420]): ?string
    {
        return app(PublicResponsiveImageService::class)->buildSrcset($url, $widths);
    }
}
