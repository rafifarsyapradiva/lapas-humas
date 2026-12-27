<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Video;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class AdminDashboardService
{
    public const CACHE_KEY = 'lapas_humas.admin.dashboard.data';

    private const CACHE_TTL_SECONDS = 180;

    public function __construct(
        private readonly SiteSettingService $siteSettingService
    ) {}

    /**
     * Hapus cache agregasi & data ringkasan Dashboard Admin saat ada mutasi data.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Kumpulkan seluruh data metrik, grafik Chart.js, aktivitas terbaru,
     * album paling banyak dilihat, pengingat izin publikasi, dan pintasan aksi untuk Dashboard Admin.
     *
     * @return array{
     *     metrics: array<string, mixed>,
     *     charts: array<string, mixed>,
     *     recentAlbums: Collection<int, Album>,
     *     topViewedAlbums: Collection<int, Album>,
     *     attention: array<string, mixed>,
     *     quickActions: list<array<string, string>>
     * }
     */
    public function getDashboardData(): array
    {
        $currentMonthKey = CarbonImmutable::now()->format('Y-m');
        $cached = Cache::get(self::CACHE_KEY);

        if (
            is_array($cached)
            && ($cached['month_key'] ?? null) === $currentMonthKey
            && is_array($cached['payload'] ?? null)
        ) {
            /** @var array{
             *     metrics: array<string, mixed>,
             *     charts: array<string, mixed>,
             *     recentAlbums: Collection<int, Album>,
             *     topViewedAlbums: Collection<int, Album>,
             *     attention: array<string, mixed>
             * } $cachedPayload
             */
            $cachedPayload = $cached['payload'];

            return [
                ...$cachedPayload,
                'quickActions' => $this->getQuickActions(),
            ];
        }

        $metrics = $this->getSummaryMetrics();
        $topViewedAlbums = ((int) ($metrics['engagement']['total_album_views'] ?? 0)) > 0
            ? $this->getTopViewedAlbums(5)
            : collect();

        $payload = [
            'metrics' => $metrics,
            'charts' => [
                'categoryDistribution' => $this->getCategoryDistributionChart(),
                'monthlyTrend' => $this->getMonthlyTrendChart(12),
                'engagement' => $this->getEngagementChart($topViewedAlbums, $metrics),
            ],
            'recentAlbums' => $this->getRecentAlbums(5),
            'topViewedAlbums' => $topViewedAlbums,
            'attention' => $this->getPendingAttentionData($metrics, 6),
        ];

        Cache::put(
            self::CACHE_KEY,
            [
                'month_key' => $currentMonthKey,
                'payload' => $payload,
            ],
            self::CACHE_TTL_SECONDS
        );

        return [
            ...$payload,
            'quickActions' => $this->getQuickActions(),
        ];
    }

    /**
     * 4 query agregasi ringkas untuk kartu metrik utama & analitik interaksi (0 N+1 query).
     *
     * @return array<string, array<string, int>>
     */
    public function getSummaryMetrics(): array
    {
        $published = PublishStatus::Published->value;
        $draft = PublishStatus::Draft->value;

        $albumAgg = DB::table('albums')
            ->selectRaw(
                'COUNT(*) as total,
                SUM(CASE WHEN status = ? AND is_cleared_for_public = 1 THEN 1 ELSE 0 END) as published,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft,
                SUM(CASE WHEN status = ? AND is_cleared_for_public = 0 THEN 1 ELSE 0 END) as pending_clearance,
                COALESCE(SUM(views_count), 0) as total_views',
                [$published, $draft, $published]
            )
            ->first();

        $photoAgg = DB::table('photos')
            ->join('albums', 'photos.album_id', '=', 'albums.id')
            ->selectRaw(
                'COUNT(photos.id) as total,
                SUM(CASE WHEN albums.status = ? AND albums.is_cleared_for_public = 1 THEN 1 ELSE 0 END) as published',
                [$published]
            )
            ->first();

        $instagramAgg = DB::table('instagram_highlights')
            ->selectRaw(
                'COUNT(*) as total,
                SUM(CASE WHEN status = ? AND is_cleared_for_public = 1 THEN 1 ELSE 0 END) as published,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft,
                SUM(CASE WHEN status = ? AND is_cleared_for_public = 0 THEN 1 ELSE 0 END) as pending_clearance,
                COALESCE(SUM(clicks_count), 0) as total_clicks',
                [$published, $draft, $published]
            )
            ->first();

        $videoAgg = DB::table('videos')
            ->selectRaw(
                'COUNT(*) as total,
                SUM(CASE WHEN status = ? AND is_cleared_for_public = 1 THEN 1 ELSE 0 END) as published,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft,
                SUM(CASE WHEN status = ? AND is_cleared_for_public = 0 THEN 1 ELSE 0 END) as pending_clearance,
                SUM(CASE WHEN status = ? AND is_cleared_for_public = 1 AND is_featured = 1 THEN 1 ELSE 0 END) as featured',
                [$published, $draft, $published, $published]
            )
            ->first();

        $totalPhotos = (int) ($photoAgg->total ?? 0);
        $publishedPhotos = (int) ($photoAgg->published ?? 0);
        $totalAlbumViews = max(0, (int) ($albumAgg->total_views ?? 0));
        $instagramHighlightClicks = max(0, (int) ($instagramAgg->total_clicks ?? 0));
        $instagramProfileClicks = max(0, (int) $this->siteSettingService->get('instagram_profile_clicks', 0));
        $instagramTotalClicks = $instagramHighlightClicks + $instagramProfileClicks;

        return [
            'albums' => [
                'total' => (int) ($albumAgg->total ?? 0),
                'published' => (int) ($albumAgg->published ?? 0),
                'draft' => (int) ($albumAgg->draft ?? 0),
                'pending_clearance' => (int) ($albumAgg->pending_clearance ?? 0),
                'total_views' => $totalAlbumViews,
            ],
            'photos' => [
                'total' => $totalPhotos,
                'published' => $publishedPhotos,
                'unpublished' => max(0, $totalPhotos - $publishedPhotos),
            ],
            'instagram' => [
                'total' => (int) ($instagramAgg->total ?? 0),
                'published' => (int) ($instagramAgg->published ?? 0),
                'draft' => (int) ($instagramAgg->draft ?? 0),
                'pending_clearance' => (int) ($instagramAgg->pending_clearance ?? 0),
                'highlight_clicks' => $instagramHighlightClicks,
                'profile_clicks' => $instagramProfileClicks,
                'total_clicks' => $instagramTotalClicks,
            ],
            'videos' => [
                'total' => (int) ($videoAgg->total ?? 0),
                'published' => (int) ($videoAgg->published ?? 0),
                'draft' => (int) ($videoAgg->draft ?? 0),
                'pending_clearance' => (int) ($videoAgg->pending_clearance ?? 0),
                'featured' => (int) ($videoAgg->featured ?? 0),
            ],
            'engagement' => [
                'total_album_views' => $totalAlbumViews,
                'instagram_highlight_clicks' => $instagramHighlightClicks,
                'instagram_profile_clicks' => $instagramProfileClicks,
                'instagram_total_clicks' => $instagramTotalClicks,
            ],
        ];
    }

    /**
     * Grafik 1: Distribusi Album & Foto per Kategori.
     *
     * @return array<string, mixed>
     */
    public function getCategoryDistributionChart(): array
    {
        $categories = Category::query()
            ->select(['id', 'name', 'sort_order'])
            ->ordered()
            ->withCount(['albums', 'publishedAlbums'])
            ->get();

        $photoCountsByCategory = DB::table('photos')
            ->join('albums', 'photos.album_id', '=', 'albums.id')
            ->select('albums.category_id', DB::raw('COUNT(photos.id) as total_photos'))
            ->groupBy('albums.category_id')
            ->pluck('total_photos', 'albums.category_id');

        $labels = [];
        $albums = [];
        $publishedAlbums = [];
        $photos = [];

        foreach ($categories as $category) {
            $labels[] = $category->name;
            $albums[] = (int) $category->albums_count;
            $publishedAlbums[] = (int) $category->published_albums_count;
            $photos[] = (int) ($photoCountsByCategory[$category->id] ?? 0);
        }

        $totalAlbums = array_sum($albums);
        $totalPhotos = array_sum($photos);

        return [
            'labels' => $labels,
            'albums' => $albums,
            'publishedAlbums' => $publishedAlbums,
            'photos' => $photos,
            'totalAlbums' => $totalAlbums,
            'totalPhotos' => $totalPhotos,
            'hasData' => $totalAlbums > 0 || $totalPhotos > 0,
        ];
    }

    /**
     * Grafik 2: Tren Publikasi Bulanan lintas-driver (MySQL & SQLite) untuk 12 bulan terakhir.
     *
     * @return array<string, mixed>
     */
    public function getMonthlyTrendChart(int $months = 12): array
    {
        $months = max(6, min(12, $months));
        $published = PublishStatus::Published->value;

        $currentMonthStart = CarbonImmutable::now()->startOfMonth();
        $windowStart = $currentMonthStart->subMonths($months - 1);
        $windowEndExclusive = $currentMonthStart->addMonth();

        $startBound = $windowStart->format('Y-m-d');
        $endExclusiveBound = $windowEndExclusive->format('Y-m-d');

        $albumExpr = $this->monthBucketExpression('event_date');
        $albumMonthly = DB::table('albums')
            ->where('status', $published)
            ->where('is_cleared_for_public', true)
            ->where('event_date', '>=', $startBound)
            ->where('event_date', '<', $endExclusiveBound)
            ->selectRaw("{$albumExpr} as month_key, COUNT(*) as total")
            ->groupByRaw($albumExpr)
            ->pluck('total', 'month_key');

        $igDateExpr = 'COALESCE(posted_at, created_at)';
        $igExpr = $this->monthBucketExpression($igDateExpr);
        $instagramMonthly = DB::table('instagram_highlights')
            ->where('status', $published)
            ->where('is_cleared_for_public', true)
            ->whereRaw("{$igDateExpr} >= ? AND {$igDateExpr} < ?", [$startBound, $endExclusiveBound])
            ->selectRaw("{$igExpr} as month_key, COUNT(*) as total")
            ->groupByRaw($igExpr)
            ->pluck('total', 'month_key');

        $videoDateExpr = 'COALESCE(video_date, created_at)';
        $videoExpr = $this->monthBucketExpression($videoDateExpr);
        $videoMonthly = DB::table('videos')
            ->where('status', $published)
            ->where('is_cleared_for_public', true)
            ->whereRaw("{$videoDateExpr} >= ? AND {$videoDateExpr} < ?", [$startBound, $endExclusiveBound])
            ->selectRaw("{$videoExpr} as month_key, COUNT(*) as total")
            ->groupByRaw($videoExpr)
            ->pluck('total', 'month_key');

        $keys = [];
        $labels = [];
        $fullLabels = [];
        $albumsSeries = [];
        $instagramSeries = [];
        $videosSeries = [];

        for ($offset = 0; $offset < $months; $offset++) {
            $cursor = $windowStart->addMonths($offset);
            $monthKey = $cursor->format('Y-m');
            $localized = $cursor->locale('id');

            $keys[] = $monthKey;
            $labels[] = $localized->translatedFormat('M y');
            $fullLabels[] = $localized->translatedFormat('F Y');
            $albumsSeries[] = (int) ($albumMonthly[$monthKey] ?? 0);
            $instagramSeries[] = (int) ($instagramMonthly[$monthKey] ?? 0);
            $videosSeries[] = (int) ($videoMonthly[$monthKey] ?? 0);
        }

        $totalPublishedInWindow = array_sum($albumsSeries)
            + array_sum($instagramSeries)
            + array_sum($videosSeries);

        return [
            'keys' => $keys,
            'labels' => $labels,
            'fullLabels' => $fullLabels,
            'albums' => $albumsSeries,
            'instagram' => $instagramSeries,
            'videos' => $videosSeries,
            'totalInWindow' => $totalPublishedInWindow,
            'hasData' => $totalPublishedInWindow > 0,
        ];
    }

    /**
     * Daftar 5 album publik paling banyak dilihat dalam 1 query tunggal (leftJoin kategori + withCount foto).
     *
     * @return Collection<int, Album>
     */
    public function getTopViewedAlbums(int $limit = 5): Collection
    {
        return Album::query()
            ->published()
            ->leftJoin('categories', 'albums.category_id', '=', 'categories.id')
            ->select([
                'albums.id',
                'albums.category_id',
                'albums.title',
                'albums.slug',
                'albums.event_date',
                'albums.views_count',
                'categories.name as category_name',
            ])
            ->withCount('photos')
            ->where('albums.views_count', '>', 0)
            ->orderByDesc('albums.views_count')
            ->orderByDesc('albums.event_date')
            ->orderByDesc('albums.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Grafik 3 (Fase 2): Perbandingan Interaksi Publik — Album Terpopuler vs Klik Menuju Instagram.
     *
     * @param  Collection<int, Album>  $topViewedAlbums
     * @param  array<string, array<string, int>>  $metrics
     * @return array<string, mixed>
     */
    public function getEngagementChart(Collection $topViewedAlbums, array $metrics): array
    {
        $instagramHighlightClicks = (int) ($metrics['engagement']['instagram_highlight_clicks'] ?? 0);

        $topHighlights = $instagramHighlightClicks > 0
            ? InstagramHighlight::query()
                ->published()
                ->where('clicks_count', '>', 0)
                ->orderByDesc('clicks_count')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'post_type', 'caption', 'post_url', 'clicks_count'])
            : collect();

        $instagramHandle = trim((string) $this->siteSettingService->get('instagram_handle', '@lapasperempuansemarang'));
        if ($instagramHandle === '') {
            $instagramHandle = '@lapasperempuansemarang';
        }

        $totalAlbumViews = (int) ($metrics['engagement']['total_album_views'] ?? 0);
        $instagramProfileClicks = (int) ($metrics['engagement']['instagram_profile_clicks'] ?? 0);
        $instagramTotalClicks = (int) ($metrics['engagement']['instagram_total_clicks'] ?? 0);

        $comparisonLabels = [];
        $comparisonFullLabels = [];
        $comparisonValues = [];
        $comparisonTypes = [];

        foreach ($topViewedAlbums as $album) {
            $comparisonLabels[] = Str::limit($album->title, 34);
            $comparisonFullLabels[] = 'Album: '.$album->title;
            $comparisonValues[] = (int) $album->views_count;
            $comparisonTypes[] = 'album';
        }

        if ($instagramProfileClicks > 0 || $instagramHighlightClicks > 0 || $topViewedAlbums->isNotEmpty()) {
            $comparisonLabels[] = 'Klik Profil Instagram';
            $comparisonFullLabels[] = "Klik Profil {$instagramHandle}";
            $comparisonValues[] = $instagramProfileClicks;
            $comparisonTypes[] = 'ig_profile';

            $comparisonLabels[] = 'Klik Postingan IG';
            $comparisonFullLabels[] = 'Total Klik Postingan Highlight Instagram';
            $comparisonValues[] = $instagramHighlightClicks;
            $comparisonTypes[] = 'ig_highlights';
        }

        $igLabels = [];
        $igFullLabels = [];
        $igValues = [];
        $igTypes = [];

        if ($instagramTotalClicks > 0) {
            $igLabels[] = 'Profil '.$instagramHandle;
            $igFullLabels[] = "Klik Tombol Profil {$instagramHandle}";
            $igValues[] = $instagramProfileClicks;
            $igTypes[] = 'ig_profile';

            foreach ($topHighlights as $highlight) {
                $captionSnippet = trim((string) ($highlight->caption ?? ''));
                $displayTitle = $captionSnippet !== ''
                    ? Str::limit($captionSnippet, 32)
                    : sprintf('Highlight #%d (%s)', $highlight->id, $highlight->post_type_label);

                $igLabels[] = $displayTitle;
                $igFullLabels[] = $captionSnippet !== ''
                    ? sprintf('%s - %s', $highlight->post_type_label, Str::limit($captionSnippet, 80))
                    : sprintf('%s - %s', $highlight->post_type_label, $highlight->post_url);
                $igValues[] = (int) $highlight->clicks_count;
                $igTypes[] = 'ig_highlights';
            }
        }

        return [
            'comparison' => [
                'labels' => $comparisonLabels,
                'fullLabels' => $comparisonFullLabels,
                'values' => $comparisonValues,
                'types' => $comparisonTypes,
            ],
            'instagram' => [
                'labels' => $igLabels,
                'fullLabels' => $igFullLabels,
                'values' => $igValues,
                'types' => $igTypes,
            ],
            'totalAlbumViews' => $totalAlbumViews,
            'instagramProfileClicks' => $instagramProfileClicks,
            'instagramHighlightClicks' => $instagramHighlightClicks,
            'instagramTotalClicks' => $instagramTotalClicks,
            'hasData' => $totalAlbumViews > 0 || $instagramTotalClicks > 0,
            'hasInstagramClicks' => $instagramTotalClicks > 0,
        ];
    }

    /**
     * Daftar 5 album terbaru beserta kategori dan jumlah foto (eager-loaded).
     *
     * @return Collection<int, Album>
     */
    public function getRecentAlbums(int $limit = 5): Collection
    {
        return Album::query()
            ->select(['id', 'category_id', 'title', 'event_date', 'status', 'is_cleared_for_public'])
            ->with('category:id,name')
            ->withCount('photos')
            ->ordered()
            ->limit($limit)
            ->get();
    }

    /**
     * Ringkasan & daftar konten yang berstatus Draft atau belum memiliki checklist izin publikasi.
     *
     * @param  array<string, array<string, int>>  $metrics
     * @return array<string, mixed>
     */
    public function getPendingAttentionData(array $metrics, int $limit = 6): array
    {
        $draft = PublishStatus::Draft->value;

        $hasPendingAlbums = ($metrics['albums']['draft'] + $metrics['albums']['pending_clearance']) > 0;
        $hasPendingInstagram = ($metrics['instagram']['draft'] + $metrics['instagram']['pending_clearance']) > 0;
        $hasPendingVideos = ($metrics['videos']['draft'] + $metrics['videos']['pending_clearance']) > 0;

        $pendingAlbums = $hasPendingAlbums
            ? Album::query()
                ->select(['id', 'category_id', 'title', 'event_date', 'status', 'is_cleared_for_public', 'updated_at'])
                ->with('category:id,name')
                ->where(function (Builder $query) use ($draft): void {
                    $query->where('status', $draft)
                        ->orWhere('is_cleared_for_public', false);
                })
                ->orderByDesc('updated_at')
                ->limit($limit)
                ->get()
                ->map(fn (Album $album): array => [
                    'type' => 'album',
                    'type_label' => 'Album Foto',
                    'title' => $album->title,
                    'subtitle' => trim(implode(' · ', array_filter([
                        $album->category?->name,
                        $album->formatted_event_date,
                    ]))),
                    'status' => $album->status,
                    'is_cleared_for_public' => $album->is_cleared_for_public,
                    'needs_urgent_clearance' => $album->status === PublishStatus::Published && ! $album->is_cleared_for_public,
                    'updated_ts' => $album->updated_at?->getTimestamp() ?? 0,
                    'edit_url' => $this->resolveAdminUrl('admin.albums.edit', ['album' => $album->id], "/admin/albums/{$album->id}/edit"),
                ])
            : collect();

        $pendingInstagram = $hasPendingInstagram
            ? InstagramHighlight::query()
                ->select(['id', 'post_type', 'caption', 'post_url', 'posted_at', 'status', 'is_cleared_for_public', 'updated_at'])
                ->where(function (Builder $query) use ($draft): void {
                    $query->where('status', $draft)
                        ->orWhere('is_cleared_for_public', false);
                })
                ->orderByDesc('updated_at')
                ->limit($limit)
                ->get()
                ->map(fn (InstagramHighlight $item): array => [
                    'type' => 'instagram',
                    'type_label' => 'Instagram',
                    'title' => Str::limit(trim((string) ($item->caption ?: $item->post_url)), 68),
                    'subtitle' => trim(implode(' · ', array_filter([
                        $item->post_type_label,
                        $item->formatted_posted_at,
                    ]))),
                    'status' => $item->status,
                    'is_cleared_for_public' => $item->is_cleared_for_public,
                    'needs_urgent_clearance' => $item->status === PublishStatus::Published && ! $item->is_cleared_for_public,
                    'updated_ts' => $item->updated_at?->getTimestamp() ?? 0,
                    'edit_url' => $this->resolveAdminUrl('admin.instagram.edit', ['instagram' => $item->id], "/admin/instagram/{$item->id}/edit"),
                ])
            : collect();

        $pendingVideos = $hasPendingVideos
            ? Video::query()
                ->select(['id', 'title', 'category_label', 'video_date', 'status', 'is_cleared_for_public', 'created_at', 'updated_at'])
                ->where(function (Builder $query) use ($draft): void {
                    $query->where('status', $draft)
                        ->orWhere('is_cleared_for_public', false);
                })
                ->orderByDesc('updated_at')
                ->limit($limit)
                ->get()
                ->map(fn (Video $video): array => [
                    'type' => 'video',
                    'type_label' => 'Video Karya',
                    'title' => $video->title,
                    'subtitle' => trim(implode(' · ', array_filter([
                        $video->category_label,
                        $video->formatted_video_date,
                    ]))),
                    'status' => $video->status,
                    'is_cleared_for_public' => $video->is_cleared_for_public,
                    'needs_urgent_clearance' => $video->status === PublishStatus::Published && ! $video->is_cleared_for_public,
                    'updated_ts' => $video->updated_at?->getTimestamp() ?? 0,
                    'edit_url' => $this->resolveAdminUrl('admin.videos.edit', ['video' => $video->id], "/admin/videos/{$video->id}/edit"),
                ])
            : collect();

        $items = $pendingAlbums
            ->concat($pendingInstagram)
            ->concat($pendingVideos)
            ->sort(static function (array $a, array $b): int {
                // Prioritaskan konten berstatus Publik yang belum diverifikasi izin tayang.
                if ($a['needs_urgent_clearance'] !== $b['needs_urgent_clearance']) {
                    return $a['needs_urgent_clearance'] ? -1 : 1;
                }

                return $b['updated_ts'] <=> $a['updated_ts'];
            })
            ->take($limit)
            ->values();

        $totalDraft = $metrics['albums']['draft']
            + $metrics['instagram']['draft']
            + $metrics['videos']['draft'];

        $totalPendingClearance = $metrics['albums']['pending_clearance']
            + $metrics['instagram']['pending_clearance']
            + $metrics['videos']['pending_clearance'];

        $totalContent = $metrics['albums']['total']
            + $metrics['instagram']['total']
            + $metrics['videos']['total'];

        return [
            'items' => $items,
            'total_pending' => $totalDraft + $totalPendingClearance,
            'total_draft' => $totalDraft,
            'total_pending_clearance' => $totalPendingClearance,
            'has_any_content' => $totalContent > 0,
        ];
    }

    /**
     * Daftar tombol aksi cepat Dashboard yang otomatis tersambung saat route Task 05 & 06 tersedia.
     *
     * @return list<array{label: string, href: string, variant: string, key: string}>
     */
    public function getQuickActions(): array
    {
        return [
            [
                'key' => 'album',
                'label' => '+ Buat Album Baru',
                'href' => $this->resolveAdminUrl('admin.albums.create', [], '/admin/albums/create'),
                'variant' => 'primary',
            ],
            [
                'key' => 'instagram',
                'label' => '+ Tambah Highlight IG',
                'href' => $this->resolveAdminUrl('admin.instagram.create', [], '/admin/instagram/create'),
                'variant' => 'outline',
            ],
            [
                'key' => 'video',
                'label' => '+ Tambah Video',
                'href' => $this->resolveAdminUrl('admin.videos.create', [], '/admin/videos/create'),
                'variant' => 'secondary',
            ],
        ];
    }

    /**
     * Ekspresi SQL format YYYY-MM lintas driver untuk MySQL/MariaDB, PostgreSQL, dan SQLite.
     * Hanya menerima ekspresi kolom internal (bukan input pengguna).
     */
    private function monthBucketExpression(string $columnExpression): string
    {
        $driver = DB::connection()->getDriverName();

        return match ($driver) {
            'sqlite' => "strftime('%Y-%m', {$columnExpression})",
            'pgsql' => "to_char({$columnExpression}, 'YYYY-MM')",
            default => "DATE_FORMAT({$columnExpression}, '%Y-%m')",
        };
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function resolveAdminUrl(string $routeName, array $parameters, string $fallbackPath): string
    {
        return Route::has($routeName)
            ? route($routeName, $parameters)
            : url($fallbackPath);
    }
}
