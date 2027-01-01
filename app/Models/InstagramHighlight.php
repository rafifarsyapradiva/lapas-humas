<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Http\Controllers\Public\SitemapController;
use App\Models\Concerns\SortsByDateColumn;
use App\Services\AdminDashboardService;
use App\Services\PublicCacheService;
use App\Services\PublicLandingService;
use Database\Factories\InstagramHighlightFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InstagramHighlight extends Model
{
    /** @use HasFactory<InstagramHighlightFactory> */
    use HasFactory;
    use SortsByDateColumn;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'post_url',
        'post_type',
        'caption',
        'thumbnail_path',
        'posted_at',
        'sort_order',
        'status',
        'is_cleared_for_public',
        'clicks_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'post_type' => InstagramPostType::class,
            'posted_at' => 'date',
            'sort_order' => 'integer',
            'status' => PublishStatus::class,
            'is_cleared_for_public' => 'boolean',
            'clicks_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            PublicLandingService::clearStatsCache();
            PublicCacheService::bump(PublicCacheService::DOMAIN_LANDING, PublicCacheService::DOMAIN_INSTAGRAM);
            SitemapController::clearCache();
            AdminDashboardService::clearCache();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * Lapisan pengaman etika publikasi: hanya highlight published DAN lolos izin publik.
     *
     * @param  Builder<InstagramHighlight>  $query
     * @return Builder<InstagramHighlight>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where($query->qualifyColumn('status'), PublishStatus::Published->value)
            ->where($query->qualifyColumn('is_cleared_for_public'), true);
    }

    /**
     * Urutkan highlight sesuai sort_order admin, lalu tanggal posting terbaru.
     *
     * @param  Builder<InstagramHighlight>  $query
     * @return Builder<InstagramHighlight>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderByDesc($query->qualifyColumn('posted_at'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * Urutkan highlight berdasarkan tanggal posting (posted_at) untuk daftar Admin.
     *
     * @param  Builder<InstagramHighlight>  $query
     * @return Builder<InstagramHighlight>
     */
    public function scopeOrderedByDate(Builder $query, string $direction = 'desc'): Builder
    {
        return $this->applyDateSort($query, 'posted_at', $direction);
    }

    public function isPublished(): bool
    {
        return $this->status === PublishStatus::Published && $this->is_cleared_for_public;
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (! is_string($this->thumbnail_path) || trim($this->thumbnail_path) === '') {
                    return null;
                }

                $trimmed = trim($this->thumbnail_path);
                if (Str::startsWith($trimmed, ['http://', 'https://'])) {
                    return $trimmed;
                }

                return Storage::disk((string) config('media.disk', 'public'))->url(ltrim($trimmed, '/'));
            },
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function postTypeLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->post_type?->label() ?? InstagramPostType::Post->label(),
        );
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function formattedPostedAt(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->posted_at?->translatedFormat('d F Y'),
        );
    }
}
