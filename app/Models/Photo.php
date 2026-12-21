<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\AdminDashboardService;
use App\Services\PublicCacheService;
use App\Services\PublicLandingService;
use Database\Factories\PhotoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Photo extends Model
{
    /** @use HasFactory<PhotoFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'album_id',
        'thumb_path',
        'large_path',
        'caption',
        'alt_text',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            PublicLandingService::clearStatsCache();
            PublicCacheService::bump(PublicCacheService::DOMAIN_LANDING, PublicCacheService::DOMAIN_GALLERY);
            AdminDashboardService::clearCache();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * @return BelongsTo<Album, $this>
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    /**
     * Urutkan foto berdasarkan urutan admin lalu ID secara deterministik.
     *
     * @param  Builder<Photo>  $query
     * @return Builder<Photo>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderBy($query->qualifyColumn('id'));
    }

    /**
     * Hanya foto yang berasal dari album terpublikasi & lolos izin tayang.
     *
     * @param  Builder<Photo>  $query
     * @return Builder<Photo>
     */
    public function scopeFromPublishedAlbum(Builder $query): Builder
    {
        return $query->whereHas('album', static function (Builder $albumQuery): void {
            $albumQuery->published();
        });
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function thumbUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->resolvePublicMediaUrl($this->thumb_path),
        );
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function largeUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->resolvePublicMediaUrl($this->large_path),
        );
    }

    /**
     * Teks alternatif aksesibel tanpa memicu lazy-load N+1 ke album.
     *
     * @return Attribute<string, never>
     */
    protected function effectiveAltText(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                if (is_string($this->alt_text) && trim($this->alt_text) !== '') {
                    return trim($this->alt_text);
                }

                if (is_string($this->caption) && trim($this->caption) !== '') {
                    return trim($this->caption);
                }

                if ($this->relationLoaded('album') && $this->album !== null) {
                    return $this->album->title;
                }

                return 'Dokumentasi kegiatan Lapas Perempuan Semarang';
            },
        );
    }

    private function resolvePublicMediaUrl(?string $path): ?string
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
}
