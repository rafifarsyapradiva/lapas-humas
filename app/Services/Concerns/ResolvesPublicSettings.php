<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Services\SiteSettingService;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait ResolvesPublicSettings
{
    /**
     * Gabungkan site_settings ter-cache dengan nilai default resmi SiteSettingSeeder.
     *
     * @param  list<string>  $requiredTextKeys
     * @return array<string, string>
     */
    protected function resolvePublicSettings(
        SiteSettingService $siteSettingService,
        array $requiredTextKeys = []
    ): array {
        $defaults = SiteSettingSeeder::defaults();
        $stored = $siteSettingService->allCached();
        $resolved = [];

        foreach ($defaults as $key => $config) {
            $defaultVal = $config['value'] !== null ? (string) $config['value'] : '';

            if (array_key_exists($key, $stored)) {
                $candidate = $stored[$key] !== null ? trim((string) $stored[$key]) : '';

                if ($candidate === '' && in_array($key, $requiredTextKeys, true)) {
                    $resolved[$key] = $defaultVal;
                } else {
                    $resolved[$key] = $candidate;
                }
            } else {
                $resolved[$key] = $defaultVal;
            }
        }

        return $resolved;
    }

    /**
     * Pecah teks multi-baris menjadi daftar paragraf bersih non-kosong.
     *
     * @return list<string>
     */
    protected function splitParagraphs(?string $text): array
    {
        $trimmed = trim((string) ($text ?? ''));
        if ($trimmed === '') {
            return [];
        }

        return array_values(array_filter(
            array_map(
                static fn (string $line): string => trim($line),
                preg_split('/\R+/', $trimmed) ?: []
            ),
            static fn (string $line): bool => $line !== ''
        ));
    }

    /**
     * Escape karakter wildcard LIKE (!, %, _) untuk klausa ANSI SQL `LIKE ? ESCAPE '!'`.
     */
    protected function escapeLikeKeyword(string $keyword): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
    }

    /**
     * Bersihkan HTML/spasi berlebih untuk deskripsi meta SEO dan batasi panjangnya.
     */
    protected function formatSeoDescription(string $text, int $limit = 155): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', strip_tags($text)));

        return Str::limit($clean, $limit);
    }

    protected function resolveMediaUrl(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return null;
        }

        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            return $trimmed;
        }

        return Storage::disk((string) config('media.disk', 'public'))->url(ltrim($trimmed, '/'));
    }

    protected function resolveAbsoluteMediaUrl(?string $path): ?string
    {
        return $this->toAbsoluteUrl($this->resolveMediaUrl($path));
    }

    protected function toAbsoluteUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        return Str::startsWith($trimmed, ['http://', 'https://']) ? $trimmed : url($trimmed);
    }
}
