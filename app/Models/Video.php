<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublishStatus;
use App\Http\Controllers\Public\SitemapController;
use App\Models\Concerns\SortsByDateColumn;
use App\Services\AdminDashboardService;
use App\Services\PublicCacheService;
use App\Services\PublicLandingService;
use App\Services\VideoEmbedService;
use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;
    use SortsByDateColumn;

    public const CATEGORY_LABELS_CACHE_KEY = 'lapas_humas.admin.video_category_labels';

    private const CATEGORY_LABELS_CACHE_TTL_SECONDS = 300;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'category_id',
        'category_label',
        'embed_url',
        'video_path',
        'thumbnail_path',
        'video_date',
        'synopsis',
        'is_featured',
        'status',
        'is_cleared_for_public',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'video_date' => 'date',
            'is_featured' => 'boolean',
            'status' => PublishStatus::class,
            'is_cleared_for_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (Video $video): void {
            if ($video->video_date === null) {
                $video->video_date = ($video->created_at ?? now())->startOfDay();
            }
        });

        $invalidate = static function (): void {
            PublicLandingService::clearStatsCache();
            PublicCacheService::bump(PublicCacheService::DOMAIN_LANDING, PublicCacheService::DOMAIN_VIDEO);
            SitemapController::clearCache();
            AdminDashboardService::clearCache();
            static::clearCategoryLabelsCache();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Daftar label kategori unik video ter-cache untuk filter daftar video admin.
     *
     * @return Collection<int, string>
     */
    public static function cachedCategoryLabels(): Collection
    {
        /** @var Collection<int, string> $labels */
        $labels = Cache::remember(
            self::CATEGORY_LABELS_CACHE_KEY,
            self::CATEGORY_LABELS_CACHE_TTL_SECONDS,
            static fn (): Collection => static::query()
                ->whereNotNull('category_label')
                ->where('category_label', '!=', '')
                ->distinct()
                ->orderBy('category_label')
                ->pluck('category_label')
        );

        return $labels;
    }

    /**
     * Daftar gabungan seluruh kategori sistem ("Kategori Kegiatan") dan kategori video eksisting.
     *
     * @return list<string>
     */
    public static function allCategoryOptions(): array
    {
        $byLower = [];

        foreach (Category::cachedOptions() as $category) {
            $name = trim((string) $category->name);
            if ($name !== '') {
                $byLower[mb_strtolower($name)] = $name;
            }
        }

        foreach (static::cachedCategoryLabels() as $rawLabel) {
            $label = trim((string) $rawLabel);
            if ($label !== '' && ! isset($byLower[mb_strtolower($label)])) {
                $byLower[mb_strtolower($label)] = $label;
            }
        }

        $merged = array_values($byLower);
        natcasesort($merged);

        return array_values($merged);
    }

    public static function clearCategoryLabelsCache(): void
    {
        Cache::forget(self::CATEGORY_LABELS_CACHE_KEY);
    }

    /**
     * Lapisan pengaman etika publikasi: hanya video published DAN lolos izin publik.
     *
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where($query->qualifyColumn('status'), PublishStatus::Published->value)
            ->where($query->qualifyColumn('is_cleared_for_public'), true);
    }

    /**
     * Filter khusus video unggulan utama.
     *
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_featured'), true);
    }

    /**
     * Urutkan video unggulan terlebih dahulu, lalu urutan admin dan terbaru.
     *
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc($query->qualifyColumn('is_featured'))
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * Urutkan video berdasarkan tanggal video (video_date) untuk daftar Admin.
     *
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopeOrderedByDate(Builder $query, string $direction = 'desc'): Builder
    {
        return $this->applyDateSort($query, 'video_date', $direction);
    }

    /**
     * Urutkan video publik berdasarkan tanggal unggah (terbaru atau terlama), bukan urutan angka.
     *
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopeOrderedPublic(Builder $query, string $direction = 'desc'): Builder
    {
        if (strtolower($direction) === 'asc') {
            return $query
                ->orderBy($query->qualifyColumn('video_date'))
                ->orderBy($query->qualifyColumn('created_at'))
                ->orderBy($query->qualifyColumn('id'));
        }

        return $query
            ->orderByDesc($query->qualifyColumn('video_date'))
            ->orderByDesc($query->qualifyColumn('created_at'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * Format tanggal video dalam Bahasa Indonesia dengan fallback aman ke created_at.
     *
     * @return Attribute<?string, never>
     */
    protected function formattedVideoDate(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => ($this->video_date ?? $this->created_at)?->translatedFormat('d F Y'),
        );
    }

    public function isPublished(): bool
    {
        return $this->status === PublishStatus::Published && $this->is_cleared_for_public;
    }

    /**
     * URL iframe embed yang tervalidasi whitelist YouTube/Vimeo (fail-closed terhadap XSS/domain asing).
     *
     * @return Attribute<?string, never>
     */
    protected function embedSrc(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => self::normalizeEmbedUrl($this->embed_url),
        );
    }

    /**
     * URL iframe embed dengan parameter autoplay=1 khusus saat Facade Video Player diklik (FR-05).
     *
     * @return Attribute<?string, never>
     */
    protected function autoplayEmbedSrc(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => app(VideoEmbedService::class)->autoplayEmbedUrl($this->embed_url),
        );
    }

    /**
     * URL thumbnail video: prioritaskan file lokal WebP, fallback aman ke thumbnail YouTube bila tersedia.
     *
     * @return Attribute<?string, never>
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (is_string($this->thumbnail_path) && trim($this->thumbnail_path) !== '') {
                    $trimmed = trim($this->thumbnail_path);
                    if (Str::startsWith($trimmed, ['http://', 'https://'])) {
                        return $trimmed;
                    }

                    return Storage::disk((string) config('media.disk', 'public'))->url(ltrim($trimmed, '/'));
                }

                return app(VideoEmbedService::class)->fallbackThumbnailUrl($this->embed_url);
            },
        );
    }

    /**
     * Kunci platform video terdeteksi ('youtube', 'vimeo', atau 'instagram') dari URL embed.
     *
     * @return Attribute<?string, never>
     */
    protected function provider(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => app(VideoEmbedService::class)->detectProvider($this->embed_url),
        );
    }

    /**
     * URL file video lokal MP4/WebM (origin sendiri, kompatibel media-src 'self').
     *
     * @return Attribute<?string, never>
     */
    protected function videoFileUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (! is_string($this->video_path) || trim($this->video_path) === '') {
                    return null;
                }

                $trimmed = trim($this->video_path);
                if (Str::startsWith($trimmed, ['http://', 'https://'])) {
                    return null;
                }

                return Storage::disk((string) config('media.disk', 'public'))->url(ltrim($trimmed, '/'));
            },
        );
    }

    /**
     * Penanda apakah video memiliki berkas MP4/WebM lokal yang dapat diputar langsung via HTML5 <video>.
     *
     * @return Attribute<bool, never>
     */
    protected function hasLocalVideo(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => $this->video_file_url !== null,
        );
    }

    /**
     * Label platform video terdeteksi ('YouTube' / 'Vimeo' / 'Instagram' / 'Video Lokal').
     *
     * @return Attribute<?string, never>
     */
    protected function providerLabel(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                $provider = app(VideoEmbedService::class)->detectProvider($this->embed_url);

                return match ($provider) {
                    'youtube' => 'YouTube',
                    'vimeo' => 'Vimeo',
                    'instagram' => 'Instagram',
                    default => $this->has_local_video ? 'Video Lokal' : null,
                };
            },
        );
    }

    /**
     * URL tonton eksternal kanonik yang aman untuk fallback pemutar (mis. "Buka di Instagram").
     *
     * @return Attribute<?string, never>
     */
    protected function externalUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => app(VideoEmbedService::class)->externalUrl($this->embed_url),
        );
    }

    /**
     * Normalisasi URL tonton/embed YouTube, Vimeo, & Instagram menjadi URL iframe aman.
     * Mengembalikan null untuk skema berbahaya atau domain di luar whitelist (PRD Bagian 9).
     */
    public static function normalizeEmbedUrl(?string $rawUrl): ?string
    {
        return app(VideoEmbedService::class)->normalize($rawUrl);
    }

    public static function extractYoutubeId(?string $rawUrl): ?string
    {
        return app(VideoEmbedService::class)->extractYoutubeId($rawUrl);
    }

    public static function extractVimeoId(?string $rawUrl): ?string
    {
        return app(VideoEmbedService::class)->extractVimeoId($rawUrl);
    }

    /**
     * @return array{type: 'p'|'reel'|'tv', shortcode: string}|null
     */
    public static function extractInstagramPost(?string $rawUrl): ?array
    {
        return app(VideoEmbedService::class)->extractInstagramPost($rawUrl);
    }
}
