<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Pengelola cache data publik berbasis versi per-domain (aman di driver file/database/redis
 * tanpa bergantung pada Cache::tags) dengan invalidasi otomatis dari event model.
 */
final class PublicCacheService
{
    public const DOMAIN_LANDING = 'landing';

    public const DOMAIN_GALLERY = 'gallery';

    public const DOMAIN_INSTAGRAM = 'instagram';

    public const DOMAIN_VIDEO = 'video';

    private const VERSION_PREFIX = 'lapas_humas.public.v.';

    private const DATA_PREFIX = 'lapas_humas.public.data.';

    private const DEFAULT_TTL_SECONDS = 300;

    /**
     * Memoization versi dalam satu lifecycle proses agar invalidasi di dalam request/test langsung terlihat.
     *
     * @var array<string, int>
     */
    private static array $versionMemo = [];

    /**
     * Ambil atau simpan data publik di cache dengan kunci terikat versi domain
     * menggunakan Laravel 12 stale-while-revalidate (Cache::flexible) untuk mencegah cache stampede.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $domain, string $suffix, Closure $callback, int $ttlSeconds = self::DEFAULT_TTL_SECONDS): mixed
    {
        $version = self::version($domain);
        $cacheKey = self::DATA_PREFIX."{$domain}.v{$version}.{$suffix}";

        return Cache::flexible($cacheKey, [$ttlSeconds, $ttlSeconds * 2], $callback);
    }

    /**
     * Naikkan versi satu atau beberapa domain cache agar seluruh entri publik terkait otomatis gugur.
     */
    public static function bump(string ...$domains): void
    {
        foreach ($domains as $domain) {
            $next = self::version($domain) + 1;
            self::$versionMemo[$domain] = $next;
            Cache::forever(self::VERSION_PREFIX.$domain, $next);
        }
    }

    /**
     * Naikkan versi seluruh domain cache publik sekaligus (dipakai saat site_settings berubah).
     */
    public static function bumpAll(): void
    {
        self::bump(
            self::DOMAIN_LANDING,
            self::DOMAIN_GALLERY,
            self::DOMAIN_INSTAGRAM,
            self::DOMAIN_VIDEO
        );
    }

    private static function version(string $domain): int
    {
        $cached = Cache::get(self::VERSION_PREFIX.$domain);

        if (is_numeric($cached)) {
            $resolved = max(1, (int) $cached);
            self::$versionMemo[$domain] = $resolved;

            return $resolved;
        }

        // Jika cache di-flush (misal antar test), reset versi memo kembali ke 1.
        $initial = 1;
        self::$versionMemo[$domain] = $initial;
        Cache::forever(self::VERSION_PREFIX.$domain, $initial);

        return $initial;
    }
}
