<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\PublicCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SocialLink extends Model
{
    public const CACHE_KEY = 'active_social_links';

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Daftar platform yang didukung beserta metadata label & placeholder default.
     *
     * @var array<string, array{name: string, placeholder_url: string, placeholder_handle: string}>
     */
    public const PLATFORMS = [
        'instagram' => [
            'name' => 'Instagram',
            'placeholder_url' => 'https://www.instagram.com/lapasperempuansemarang/',
            'placeholder_handle' => '@lapasperempuansemarang',
        ],
        'tiktok' => [
            'name' => 'TikTok',
            'placeholder_url' => 'https://www.tiktok.com/@lppsemarang',
            'placeholder_handle' => '@lppsemarang',
        ],
        'threads' => [
            'name' => 'Threads',
            'placeholder_url' => 'https://www.threads.net/@lapasperempuansemarang',
            'placeholder_handle' => '@lapasperempuansemarang',
        ],
        'x' => [
            'name' => 'X (Twitter)',
            'placeholder_url' => 'https://twitter.com/LPP_Semarang',
            'placeholder_handle' => '@LPP_Semarang',
        ],
        'youtube' => [
            'name' => 'YouTube',
            'placeholder_url' => 'https://www.youtube.com/@lapasperempuan_semarang',
            'placeholder_handle' => '@lapasperempuan_semarang',
        ],
        'facebook' => [
            'name' => 'Facebook',
            'placeholder_url' => 'https://www.facebook.com/lapasperempuansemarang',
            'placeholder_handle' => 'Lapas Perempuan Semarang',
        ],
        'website' => [
            'name' => 'Website Resmi',
            'placeholder_url' => 'https://lppsemarang.kemenkumham.go.id',
            'placeholder_handle' => 'lppsemarang.kemenkumham.go.id',
        ],
        'other' => [
            'name' => 'Tautan Lainnya',
            'placeholder_url' => 'https://...',
            'placeholder_handle' => '@akunresmi',
        ],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'platform',
        'label',
        'handle',
        'url',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            static::clearPublicCache();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * @return list<string>
     */
    public static function platformKeys(): array
    {
        return array_keys(self::PLATFORMS);
    }

    /**
     * Opsi platform untuk komponen `<x-form-select>`.
     *
     * @return array<string, string>
     */
    public static function platformSelectOptions(): array
    {
        $options = [];
        foreach (self::PLATFORMS as $key => $meta) {
            $options[$key] = $meta['name'];
        }

        return $options;
    }

    public function getPlatformNameAttribute(): string
    {
        $key = strtolower(trim((string) $this->platform));

        return self::PLATFORMS[$key]['name'] ?? ucfirst($key !== '' ? $key : 'Lainnya');
    }

    /**
     * Validasi ringan untuk memastikan URL aman sebelum dirender di href publik.
     */
    public function getSafeUrlAttribute(): ?string
    {
        $url = trim((string) ($this->url ?? ''));
        if ($url === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $url;
    }

    /**
     * Filter hanya tautan yang aktif dan memiliki URL valid.
     *
     * @param  Builder<SocialLink>  $query
     * @return Builder<SocialLink>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where($query->qualifyColumn('is_active'), true)
            ->whereNotNull($query->qualifyColumn('url'))
            ->where($query->qualifyColumn('url'), '!=', '');
    }

    /**
     * Urutkan berdasarkan sort_order ascending lalu id ascending.
     *
     * @param  Builder<SocialLink>  $query
     * @return Builder<SocialLink>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderBy($query->qualifyColumn('id'));
    }

    /**
     * Ambil koleksi tautan media sosial aktif yang aman & ter-cache untuk Header & Footer.
     *
     * @return EloquentCollection<int, SocialLink>
     */
    public static function cachedActive(): EloquentCollection
    {
        try {
            /** @var mixed $cached */
            $cached = Cache::get(self::CACHE_KEY);
            if ($cached instanceof EloquentCollection) {
                return $cached;
            }

            if (! Schema::hasTable('social_links')) {
                return new EloquentCollection;
            }

            /** @var EloquentCollection<int, SocialLink> $links */
            $links = Cache::remember(
                self::CACHE_KEY,
                self::CACHE_TTL_SECONDS,
                static function (): EloquentCollection {
                    if (! Schema::hasTable('social_links')) {
                        return new EloquentCollection;
                    }

                    return static::query()
                        ->select(['id', 'platform', 'label', 'handle', 'url', 'is_active', 'sort_order'])
                        ->active()
                        ->ordered()
                        ->get()
                        ->filter(static fn (SocialLink $item): bool => $item->safe_url !== null)
                        ->values();
                }
            );

            return $links;
        } catch (Throwable $e) {
            Log::warning('SocialLink gagal memuat tautan media sosial aktif; fallback ke koleksi kosong.', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return new EloquentCollection;
        }
    }

    public static function clearPublicCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        PublicCacheService::bumpAll();
    }
}
