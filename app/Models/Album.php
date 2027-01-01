<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublishStatus;
use App\Http\Controllers\Public\SitemapController;
use App\Models\Concerns\SortsByDateColumn;
use App\Services\AdminDashboardService;
use App\Services\PublicCacheService;
use App\Services\PublicLandingService;
use Database\Factories\AlbumFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Album extends Model
{
    /** @use HasFactory<AlbumFactory> */
    use HasFactory;
    use SortsByDateColumn;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'event_date',
        'description',
        'photographer',
        'cover_photo_path',
        'status',
        'is_cleared_for_public',
        'views_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'status' => PublishStatus::class,
            'is_cleared_for_public' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            PublicLandingService::clearStatsCache();
            PublicCacheService::bump(PublicCacheService::DOMAIN_LANDING, PublicCacheService::DOMAIN_GALLERY);
            SitemapController::clearCache();
            AdminDashboardService::clearCache();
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
     * @return HasMany<Photo, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->ordered();
    }

    /**
     * Lapisan pengaman etika publikasi: hanya album berstatus published DAN lolos izin publik.
     *
     * @param  Builder<Album>  $query
     * @return Builder<Album>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where($query->qualifyColumn('status'), PublishStatus::Published->value)
            ->where($query->qualifyColumn('is_cleared_for_public'), true);
    }

    /**
     * Urutkan album dari tanggal kegiatan terbaru.
     *
     * @param  Builder<Album>  $query
     * @return Builder<Album>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc($query->qualifyColumn('event_date'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * Urutkan album berdasarkan tanggal kegiatan (event_date) untuk daftar Admin.
     *
     * @param  Builder<Album>  $query
     * @return Builder<Album>
     */
    public function scopeOrderedByDate(Builder $query, string $direction = 'desc'): Builder
    {
        return $this->applyDateSort($query, 'event_date', $direction);
    }

    /**
     * Filter album berdasarkan slug kategori secara aman (parameterized).
     *
     * @param  Builder<Album>  $query
     * @return Builder<Album>
     */
    public function scopeByCategorySlug(Builder $query, string $slug): Builder
    {
        return $query->whereHas('category', static function (Builder $categoryQuery) use ($slug): void {
            $categoryQuery->where('slug', $slug);
        });
    }

    public function isPublished(): bool
    {
        return $this->status === PublishStatus::Published && $this->is_cleared_for_public;
    }

    /**
     * URL foto sampul album tanpa memicu lazy-load N+1.
     *
     * @return Attribute<?string, never>
     */
    protected function coverUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                $path = is_string($this->cover_photo_path) ? trim($this->cover_photo_path) : '';

                if ($path !== '') {
                    return $this->resolvePublicMediaUrl($path);
                }

                // Fallback hanya jika relasi photos sudah di-eager-load agar bebas N+1 query.
                if ($this->relationLoaded('photos')) {
                    /** @var Photo|null $firstPhoto */
                    $firstPhoto = $this->photos->first();

                    return $firstPhoto?->thumb_url;
                }

                return null;
            },
        );
    }

    /**
     * Format tanggal acara bahasa Indonesia (contoh: 17 Desember 2026).
     *
     * @return Attribute<?string, never>
     */
    protected function formattedEventDate(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->event_date?->translatedFormat('d F Y'),
        );
    }

    private function resolvePublicMediaUrl(string $path): string
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return Storage::disk((string) config('media.disk', 'public'))->url(ltrim($path, '/'));
    }
}
