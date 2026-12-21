<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Layanan penyedia atribut gambar responsif (srcset & sizes) berformat WebP
 * khusus untuk tampilan publik agar perangkat mobile/desktop hanya mengunduh
 * ukuran piksel yang proporsional tanpa mengubah berkas media asli.
 *
 * Seluruh pemetaan varian disimpan dalam satu manifest cache tunggal agar
 * rendering halaman publik mengeksekusi 0 disk-stat per kartu gambar saat cache hangat.
 */
class PublicResponsiveImageService
{
    private const VARIANT_PREFIX = '_variants';

    private const MANIFEST_CACHE_KEY = 'lapas_humas.public.img_srcset_manifest';

    private const MANIFEST_TTL_SECONDS = 86400;

    /**
     * Manifest per-request: [relativePath|widths => list<array{rel: string, w: int}>|false].
     *
     * @var array<string, list<array{rel: string, w: int}>|false>|null
     */
    private ?array $manifest = null;

    private bool $manifestDirty = false;

    /**
     * Memoization per-request: [url|widths => ?string].
     *
     * @var array<string, ?string>
     */
    private array $memo = [];

    private ?string $storageUrlPrefix = null;

    /**
     * Bangun atribut `srcset` untuk URL media lokal pada disk publik.
     *
     * @param  list<int>  $widths
     */
    public function buildSrcset(?string $url, array $widths = [420]): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $trimmedUrl = trim($url);
        $sortedWidths = array_values(array_unique(array_filter(
            array_map(static fn (mixed $w): int => (int) $w, $widths),
            static fn (int $w): bool => $w >= 120 && $w <= 1600
        )));
        sort($sortedWidths);

        if ($sortedWidths === []) {
            return null;
        }

        $widthsKey = implode(',', $sortedWidths);
        $memoKey = $trimmedUrl.'|'.$widthsKey;
        if (array_key_exists($memoKey, $this->memo)) {
            return $this->memo[$memoKey];
        }

        $relativePath = $this->extractStorageRelativePath($trimmedUrl);
        if ($relativePath === null) {
            return $this->memo[$memoKey] = null;
        }

        // Di lingkungan unit test (Storage::fake), hindari menulis cache manifest global.
        if (app()->runningUnitTests()) {
            return $this->memo[$memoKey] = null;
        }

        $manifest = $this->loadManifest();
        $entryKey = $relativePath.'|'.$widthsKey;

        if (! array_key_exists($entryKey, $manifest)) {
            $manifest[$entryKey] = $this->computeEntry($relativePath, $sortedWidths);
            $this->manifest = $manifest;
            $this->manifestDirty = true;
            Cache::put(self::MANIFEST_CACHE_KEY, $manifest, self::MANIFEST_TTL_SECONDS);
            $this->manifestDirty = false;
        }

        $entry = $manifest[$entryKey];
        if (! is_array($entry) || $entry === []) {
            return $this->memo[$memoKey] = null;
        }

        $prefix = $this->resolveStorageUrlPrefix();
        $parts = [];
        foreach ($entry as $item) {
            $parts[] = $prefix.$item['rel'].' '.$item['w'].'w';
        }

        return $this->memo[$memoKey] = implode(', ', $parts);
    }

    /**
     * Pra-hasilkan seluruh varian responsif untuk semua gambar WebP di storage publik
     * sekaligus menghangatkan manifest cache tunggal.
     *
     * @param  list<int>  $heroWidths
     * @param  list<int>  $cardWidths
     * @return array{processed: int, variants_created: int}
     */
    public function warmAllVariants(array $heroWidths = [640, 960], array $cardWidths = [420]): array
    {
        $diskName = (string) config('media.disk', 'public');
        $disk = Storage::disk($diskName);
        $processed = 0;
        $created = 0;
        $manifest = [];

        foreach ($disk->allFiles() as $file) {
            $normalized = ltrim(str_replace('\\', '/', $file), '/');
            if (
                Str::startsWith($normalized, self::VARIANT_PREFIX.'/')
                || ! preg_match('/\.(webp|jpe?g|png)$/i', $normalized)
            ) {
                continue;
            }

            $widths = Str::startsWith($normalized, ['settings/hero/', 'settings/about/'])
                ? $heroWidths
                : $cardWidths;
            sort($widths);

            $processed++;
            $entry = $this->computeEntry($normalized, $widths);
            $manifest[$normalized.'|'.implode(',', $widths)] = $entry;
            if (is_array($entry)) {
                $created += max(0, count($entry) - 1);
            }
        }

        $this->manifest = $manifest;
        Cache::put(self::MANIFEST_CACHE_KEY, $manifest, self::MANIFEST_TTL_SECONDS);

        return ['processed' => $processed, 'variants_created' => $created];
    }

    /**
     * @return array<string, list<array{rel: string, w: int}>|false>
     */
    private function loadManifest(): array
    {
        if ($this->manifest !== null) {
            return $this->manifest;
        }

        $cached = Cache::get(self::MANIFEST_CACHE_KEY);
        if (is_array($cached)) {
            /** @var array<string, list<array{rel: string, w: int}>|false> $cached */
            return $this->manifest = $cached;
        }

        return $this->manifest = [];
    }

    private function resolveStorageUrlPrefix(): string
    {
        if ($this->storageUrlPrefix !== null) {
            return $this->storageUrlPrefix;
        }

        $sample = Storage::disk((string) config('media.disk', 'public'))->url('__x__');

        return $this->storageUrlPrefix = Str::beforeLast($sample, '__x__');
    }

    /**
     * @param  list<int>  $widths
     * @return list<array{rel: string, w: int}>|false
     */
    private function computeEntry(string $relativePath, array $widths): array|false
    {
        $diskName = (string) config('media.disk', 'public');
        $disk = Storage::disk($diskName);

        try {
            if (! $disk->exists($relativePath)) {
                return false;
            }
            $sourceAbsPath = $disk->path($relativePath);
        } catch (Throwable) {
            return false;
        }

        if (! is_string($sourceAbsPath) || ! is_file($sourceAbsPath)) {
            return false;
        }

        $info = @getimagesize($sourceAbsPath);
        if (! is_array($info)) {
            return false;
        }

        $naturalWidth = (int) ($info[0] ?? 0);
        if ($naturalWidth <= 0) {
            return false;
        }

        $entries = [];
        foreach ($widths as $targetWidth) {
            if ($targetWidth >= (int) round($naturalWidth * 0.88)) {
                continue;
            }

            $variantRelPath = $this->ensureVariantExists($diskName, $relativePath, $sourceAbsPath, $targetWidth);
            if ($variantRelPath !== null) {
                $entries[] = ['rel' => $variantRelPath, 'w' => $targetWidth];
            }
        }

        if ($entries === []) {
            return false;
        }

        $entries[] = ['rel' => $relativePath, 'w' => $naturalWidth];

        return $entries;
    }

    private function ensureVariantExists(
        string $diskName,
        string $relativePath,
        string $sourceAbsPath,
        int $targetWidth
    ): ?string {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return null;
        }

        $pathInfo = pathinfo($relativePath);
        $dir = isset($pathInfo['dirname']) && $pathInfo['dirname'] !== '.' ? trim($pathInfo['dirname'], '/') : '';
        $filename = (string) ($pathInfo['filename'] ?? '');
        if ($filename === '') {
            return null;
        }

        $variantRelPath = self::VARIANT_PREFIX."/{$targetWidth}w/".($dir !== '' ? "{$dir}/" : '')."{$filename}.webp";
        $disk = Storage::disk($diskName);
        $variantAbsPath = $disk->path($variantRelPath);

        if (is_file($variantAbsPath) && (@filemtime($variantAbsPath) ?: 0) >= (@filemtime($sourceAbsPath) ?: 0)) {
            return $variantRelPath;
        }

        $info = @getimagesize($sourceAbsPath);
        if (! is_array($info)) {
            return null;
        }

        $origWidth = (int) ($info[0] ?? 0);
        $origHeight = (int) ($info[1] ?? 0);
        $imageType = (int) ($info[2] ?? 0);

        if ($origWidth <= $targetWidth || $origHeight <= 0) {
            return null;
        }

        $srcImg = match ($imageType) {
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourceAbsPath) : false,
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($sourceAbsPath) : false,
            IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($sourceAbsPath) : false,
            default => false,
        };

        if ($srcImg === false) {
            return null;
        }

        $targetHeight = max(1, (int) round($origHeight * ($targetWidth / $origWidth)));
        $dstImg = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($dstImg === false) {
            imagedestroy($srcImg);

            return null;
        }

        imagealphablending($dstImg, false);
        imagesavealpha($dstImg, true);
        $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
        imagefilledrectangle($dstImg, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $targetWidth, $targetHeight, $origWidth, $origHeight);

        $parentDir = dirname($variantAbsPath);
        if (! is_dir($parentDir)) {
            @mkdir($parentDir, 0755, true);
        }

        $quality = $targetWidth <= 640 ? 78 : 80;
        $written = @imagewebp($dstImg, $variantAbsPath, $quality);

        imagedestroy($dstImg);
        imagedestroy($srcImg);

        return $written && is_file($variantAbsPath) ? $variantRelPath : null;
    }

    private function extractStorageRelativePath(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            $appHost = parse_url((string) config('app.url', ''), PHP_URL_HOST);
            $requestHost = app()->bound('request') ? request()->getHost() : null;
            $allowedHosts = array_filter([$appHost, $requestHost, '127.0.0.1', 'localhost']);
            if (! in_array(strtolower($host), array_map('strtolower', $allowedHosts), true)) {
                return null;
            }
        }

        $prefix = '/storage/';
        $pos = strpos($path, $prefix);
        if ($pos === false) {
            return null;
        }

        $relative = ltrim(substr($path, $pos + strlen($prefix)), '/');
        if ($relative === '' || str_contains($relative, '..') || Str::startsWith($relative, self::VARIANT_PREFIX.'/')) {
            return null;
        }

        return $relative;
    }
}
