<?php

declare(strict_types=1);

namespace App\Models;

use App\Http\Controllers\Public\SitemapController;
use App\Services\AdminDashboardService;
use App\Services\PublicCacheService;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public const OPTIONS_CACHE_KEY = 'lapas_humas.admin.category_options';

    private const OPTIONS_CACHE_TTL_SECONDS = 300;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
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
            PublicCacheService::bump(PublicCacheService::DOMAIN_LANDING, PublicCacheService::DOMAIN_GALLERY);
            static::clearOptionsCache();
            AdminDashboardService::clearCache();
            SitemapController::clearCache();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * Daftar opsi kategori (id & name) ter-cache untuk dropdown filter/form admin.
     *
     * @return EloquentCollection<int, Category>
     */
    public static function cachedOptions(): EloquentCollection
    {
        /** @var EloquentCollection<int, Category> $options */
        $options = Cache::remember(
            self::OPTIONS_CACHE_KEY,
            self::OPTIONS_CACHE_TTL_SECONDS,
            static fn (): EloquentCollection => static::query()->ordered()->get(['id', 'name'])
        );

        return $options;
    }

    public static function clearOptionsCache(): void
    {
        Cache::forget(self::OPTIONS_CACHE_KEY);
    }

    /**
     * @return HasMany<Album, $this>
     */
    public function albums(): HasMany
    {
        return $this->hasMany(Album::class);
    }

    /**
     * Relasi khusus album terpublikasi yang sudah lolos verifikasi izin tayang.
     *
     * @return HasMany<Album, $this>
     */
    public function publishedAlbums(): HasMany
    {
        return $this->hasMany(Album::class)->published();
    }

    /**
     * Urutkan kategori sesuai prioritas tampilan publik.
     *
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderBy($query->qualifyColumn('name'));
    }
}
