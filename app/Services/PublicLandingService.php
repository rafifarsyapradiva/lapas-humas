<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Video;
use App\Services\Concerns\ResolvesPublicSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class PublicLandingService
{
    use ResolvesPublicSettings;

    public const STATS_CACHE_KEY = 'lapas_humas.public.auto_stats';

    private const STATS_CACHE_TTL_SECONDS = 300;

    public const INITIAL_ALBUMS_LIMIT = 9;

    public const INSTAGRAM_LIMIT = 6;

    public const VIDEOS_LIMIT = 6;

    /**
     * Key teks esensial yang wajib punya fallback ke default seeder bila nilainya kosong.
     *
     * @var list<string>
     */
    private const REQUIRED_TEXT_KEYS = [
        'site_name',
        'hero_title',
        'hero_cta_primary_label',
        'hero_cta_secondary_label',
        'gallery_section_title',
        'instagram_handle',
        'instagram_url',
        'instagram_section_title',
        'video_section_title',
        'stats_albums_label',
        'stats_photos_label',
        'stats_videos_label',
        'about_title',
    ];

    public function __construct(
        private readonly SiteSettingService $siteSettingService,
        private readonly InstagramEmbedService $instagramEmbedService
    ) {}

    /**
     * Hapus cache statistik otomatis & data publik terkait setiap kali konten dipublikasikan/diubah/dihapus.
     */
    public static function clearStatsCache(): void
    {
        Cache::forget(self::STATS_CACHE_KEY);
        PublicCacheService::bump(
            PublicCacheService::DOMAIN_LANDING,
            PublicCacheService::DOMAIN_GALLERY
        );
    }

    /**
     * Siapkan seluruh data 8 section Landing Page Publik (GET /) secara efisien (0 N+1 query & ter-cache).
     *
     * @return array<string, mixed>
     */
    public function getLandingData(): array
    {
        $settings = $this->resolvePublicSettings($this->siteSettingService, self::REQUIRED_TEXT_KEYS);
        $stats = $this->getPublishedStats($settings);

        /**
         * @var array{
         *     categories: Collection<int, Category>,
         *     albums: Collection<int, Album>,
         *     instagramHighlights: Collection<int, InstagramHighlight>,
         *     publishedVideos: Collection<int, Video>
         * } $snapshot
         */
        $snapshot = PublicCacheService::remember(
            PublicCacheService::DOMAIN_LANDING,
            'home_snapshot',
            static function (): array {
                $categories = Category::query()
                    ->ordered()
                    ->withCount('publishedAlbums')
                    ->get(['id', 'name', 'slug', 'sort_order']);

                $albums = Album::query()
                    ->published()
                    ->select(['id', 'category_id', 'title', 'slug', 'event_date', 'cover_photo_path'])
                    ->with('category:id,name,slug')
                    ->withCount('photos')
                    ->ordered()
                    ->limit(self::INITIAL_ALBUMS_LIMIT)
                    ->get();

                $instagramHighlights = InstagramHighlight::query()
                    ->published()
                    ->select(['id', 'post_url', 'post_type', 'caption', 'thumbnail_path', 'posted_at', 'sort_order'])
                    ->ordered()
                    ->limit(self::INSTAGRAM_LIMIT)
                    ->get();

                $publishedVideos = Video::query()
                    ->published()
                    ->select([
                        'id', 'title', 'slug', 'category_label', 'embed_url', 'video_path',
                        'thumbnail_path', 'duration', 'creator_role', 'synopsis',
                        'is_featured', 'sort_order', 'created_at',
                    ])
                    ->ordered()
                    ->limit(self::VIDEOS_LIMIT)
                    ->get();

                return [
                    'categories' => $categories,
                    'albums' => $albums,
                    'instagramHighlights' => $instagramHighlights,
                    'publishedVideos' => $publishedVideos,
                ];
            }
        );

        $categories = $snapshot['categories'];
        $albums = $snapshot['albums'];
        $instagramHighlights = $snapshot['instagramHighlights'];
        $publishedVideos = $snapshot['publishedVideos'];

        // Setiap album terpublikasi memiliki FK category_id wajib, sehingga penjumlahan
        // published_albums_count memberi total akurat tanpa tambahan query COUNT terpisah.
        $totalPublishedAlbums = (int) $categories->sum('published_albums_count');

        /** @var Video|null $featuredVideo */
        $featuredVideo = $publishedVideos->firstWhere('is_featured', true)
            ?? $publishedVideos->sortByDesc('id')->first();

        /** @var Collection<int, Video> $otherVideos */
        $otherVideos = $featuredVideo !== null
            ? $publishedVideos
                ->reject(static fn (Video $video): bool => $video->id === $featuredVideo->id)
                ->values()
            : collect();

        $videoCategories = $this->extractVideoCategories($otherVideos);
        $heroImages = $this->resolveHeroImages($settings, $albums);

        $galleryArchiveHref = $this->resolveGalleryArchiveUrl();
        $instagramPageHref = Route::has('instagram.index') ? route('instagram.index') : url('/instagram');
        $videoPageHref = Route::has('video.index') ? route('video.index') : url('/video');
        $aboutPageHref = Route::has('about.index') ? route('about.index') : url('/tentang');
        $instagramUrl = $settings['instagram_url'];
        $instagramProfileHref = Route::has('go.instagram.profile')
            ? route('go.instagram.profile')
            : $instagramUrl;

        $aboutParagraphs = $this->splitParagraphs($settings['about_description'] ?? '');
        $aboutSummaryParagraphs = $this->summarizeAboutParagraphs($aboutParagraphs);

        $firstHeroUrl = is_string($heroImages[0]['url'] ?? null) ? $heroImages[0]['url'] : null;
        $ogImageUrl = $this->resolveAbsoluteMediaUrl($settings['seo_og_image_path'] ?? null)
            ?? $this->resolveAbsoluteMediaUrl($settings['hero_image_path'] ?? null)
            ?? $this->toAbsoluteUrl($firstHeroUrl);

        $seoTitle = $settings['seo_meta_title'] !== '' ? $settings['seo_meta_title'] : $settings['site_name'];
        $seoDescription = $settings['seo_meta_description'] !== '' ? $settings['seo_meta_description'] : $settings['hero_subtitle'];

        return [
            'settings' => $settings,
            'seo' => [
                'title' => $seoTitle,
                'description' => $this->formatSeoDescription($seoDescription, 155),
                'canonical' => route('home'),
                'og_image' => $ogImageUrl ?? '',
                'og_image_alt' => $seoTitle,
            ],
            'hero' => [
                'tagline' => $settings['site_tagline'],
                'title' => $settings['hero_title'],
                'subtitle' => $settings['hero_subtitle'],
                'cta_primary_label' => $settings['hero_cta_primary_label'],
                'cta_secondary_label' => $settings['hero_cta_secondary_label'],
                'cta_primary_href' => $galleryArchiveHref,
                'cta_secondary_href' => $videoPageHref,
                'images' => $heroImages,
            ],
            'stats' => $stats,
            'gallery' => [
                'title' => $settings['gallery_section_title'],
                'subtitle' => $settings['gallery_section_subtitle'],
                'categories' => $categories,
                'albums' => $albums,
                'total_published' => $totalPublishedAlbums,
                'pagination' => $this->buildPaginationMeta(1, self::INITIAL_ALBUMS_LIMIT, $totalPublishedAlbums),
                'archive_href' => $galleryArchiveHref,
                'filter_endpoint' => route('home.albums'),
                'initial_items_json' => $albums
                    ->map(fn (Album $album): array => $this->serializeAlbumCard($album))
                    ->values()
                    ->all(),
            ],
            'instagram' => [
                'handle' => $settings['instagram_handle'],
                'url' => $instagramUrl,
                'profile_href' => $instagramProfileHref,
                'page_href' => $instagramPageHref,
                'title' => $settings['instagram_section_title'],
                'description' => $settings['instagram_section_description'],
                'highlights' => $instagramHighlights,
                'highlights_json' => $instagramHighlights
                    ->map(fn (InstagramHighlight $highlight): array => $this->serializeInstagramHighlight($highlight, $settings['instagram_handle']))
                    ->values()
                    ->all(),
            ],
            'video' => [
                'title' => $settings['video_section_title'],
                'subtitle' => $settings['video_section_subtitle'],
                'page_href' => $videoPageHref,
                'featured' => $featuredVideo,
                'others' => $otherVideos,
                'categories' => $videoCategories,
                'other_videos_json' => $otherVideos
                    ->map(fn (Video $video): array => $this->serializeVideoItem($video))
                    ->values()
                    ->all(),
            ],
            'about' => [
                'title' => $settings['about_title'],
                'paragraphs' => $aboutParagraphs,
                'summary_paragraphs' => $aboutSummaryParagraphs,
                'has_more_narrative' => count($aboutParagraphs) > count($aboutSummaryParagraphs),
                'credit' => $settings['about_credit'],
                'publication_notice' => $settings['about_publication_notice'],
                'image_url' => $this->resolveMediaUrl($settings['about_image_path'] ?? null),
                'page_href' => $aboutPageHref,
            ],
        ];
    }

    /**
     * Ambil daftar album publik berdasarkan kategori dan halaman untuk endpoint landing page.
     *
     * @return array{
     *     active_category: string,
     *     category_name: ?string,
     *     total_in_category: int,
     *     archive_url: string,
     *     pagination: array{
     *         current_page: int,
     *         last_page: int,
     *         per_page: int,
     *         total: int,
     *         from: int,
     *         to: int,
     *         has_pages: bool,
     *         has_prev: bool,
     *         has_more: bool
     *     },
     *     albums: list<array<string, mixed>>
     * }
     */
    public function getAlbumsForCategory(
        ?string $categorySlug,
        int $limit = self::INITIAL_ALBUMS_LIMIT,
        int $page = 1
    ): array {
        $normalizedSlug = is_string($categorySlug) ? strtolower(trim($categorySlug)) : '';
        $boundedLimit = max(1, min(12, $limit));
        $requestedPage = max(1, $page);
        $cacheSlug = $normalizedSlug !== '' ? $normalizedSlug : 'all';

        /**
         * @var array{
         *     active_category: string,
         *     category_name: ?string,
         *     category_slug_for_url: ?string,
         *     total_in_category: int,
         *     pagination: array{
         *         current_page: int,
         *         last_page: int,
         *         per_page: int,
         *         total: int,
         *         from: int,
         *         to: int,
         *         has_pages: bool,
         *         has_prev: bool,
         *         has_more: bool
         *     },
         *     albums: Collection<int, Album>
         * } $cached
         */
        $cached = PublicCacheService::remember(
            PublicCacheService::DOMAIN_GALLERY,
            'home_albums.'.md5($cacheSlug.'|'.$boundedLimit.'|'.$requestedPage),
            function () use ($normalizedSlug, $boundedLimit, $requestedPage): array {
                $baseQuery = Album::query()->published();

                $activeCategory = 'all';
                $categoryName = null;
                $categorySlugForUrl = null;

                if ($normalizedSlug !== '' && $normalizedSlug !== 'all') {
                    $category = Category::query()
                        ->where('slug', $normalizedSlug)
                        ->first(['id', 'name', 'slug']);

                    if ($category === null) {
                        return [
                            'active_category' => $normalizedSlug,
                            'category_name' => null,
                            'category_slug_for_url' => null,
                            'total_in_category' => 0,
                            'pagination' => $this->buildPaginationMeta(1, $boundedLimit, 0),
                            'albums' => collect(),
                        ];
                    }

                    $activeCategory = $category->slug;
                    $categoryName = $category->name;
                    $categorySlugForUrl = $category->slug;
                    $baseQuery->where('category_id', $category->id);
                }

                $totalInCategory = (clone $baseQuery)->count();
                $pagination = $this->buildPaginationMeta($requestedPage, $boundedLimit, $totalInCategory);

                $albums = $totalInCategory > 0
                    ? $baseQuery
                        ->select(['id', 'category_id', 'title', 'slug', 'event_date', 'cover_photo_path'])
                        ->with('category:id,name,slug')
                        ->withCount('photos')
                        ->ordered()
                        ->forPage($pagination['current_page'], $boundedLimit)
                        ->get()
                    : collect();

                return [
                    'active_category' => $activeCategory,
                    'category_name' => $categoryName,
                    'category_slug_for_url' => $categorySlugForUrl,
                    'total_in_category' => $totalInCategory,
                    'pagination' => $pagination,
                    'albums' => $albums,
                ];
            }
        );

        return [
            'active_category' => $cached['active_category'],
            'category_name' => $cached['category_name'],
            'total_in_category' => $cached['total_in_category'],
            'archive_url' => $this->resolveGalleryArchiveUrl($cached['category_slug_for_url']),
            'pagination' => $cached['pagination'],
            'albums' => $cached['albums']
                ->map(fn (Album $album): array => $this->serializeAlbumCard($album))
                ->values()
                ->all(),
        ];
    }

    /**
     * Susun metadata pagination terstandar tanpa menambah query database.
     *
     * @return array{
     *     current_page: int,
     *     last_page: int,
     *     per_page: int,
     *     total: int,
     *     from: int,
     *     to: int,
     *     has_pages: bool,
     *     has_prev: bool,
     *     has_more: bool
     * }
     */
    private function buildPaginationMeta(int $page, int $perPage, int $total): array
    {
        $safePerPage = max(1, $perPage);
        $safeTotal = max(0, $total);
        $lastPage = max(1, (int) ceil($safeTotal / $safePerPage));
        $currentPage = min(max(1, $page), $lastPage);

        if ($safeTotal === 0) {
            return [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $safePerPage,
                'total' => 0,
                'from' => 0,
                'to' => 0,
                'has_pages' => false,
                'has_prev' => false,
                'has_more' => false,
            ];
        }

        $from = (($currentPage - 1) * $safePerPage) + 1;
        $to = min($safeTotal, $currentPage * $safePerPage);

        return [
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'per_page' => $safePerPage,
            'total' => $safeTotal,
            'from' => $from,
            'to' => $to,
            'has_pages' => $lastPage > 1,
            'has_prev' => $currentPage > 1,
            'has_more' => $currentPage < $lastPage,
        ];
    }

    /**
     * Hitung pita statistik secara otomatis ter-cache dari data CMS terpublikasi.
     *
     * @param  array<string, string>|null  $settings
     * @return array{
     *     mode: 'auto',
     *     items: list<array{key: string, label: string, value: int, formatted: string}>
     * }
     */
    public function getPublishedStats(?array $settings = null): array
    {
        $resolvedSettings = $settings ?? $this->resolvePublicSettings($this->siteSettingService, self::REQUIRED_TEXT_KEYS);
        $counts = $this->getAutoStatsCounts();

        return [
            'mode' => 'auto',
            'items' => [
                [
                    'key' => 'albums',
                    'label' => $resolvedSettings['stats_albums_label'],
                    'value' => $counts['albums'],
                    'formatted' => number_format($counts['albums'], 0, ',', '.'),
                ],
                [
                    'key' => 'photos',
                    'label' => $resolvedSettings['stats_photos_label'],
                    'value' => $counts['photos'],
                    'formatted' => number_format($counts['photos'], 0, ',', '.'),
                ],
                [
                    'key' => 'videos',
                    'label' => $resolvedSettings['stats_videos_label'],
                    'value' => $counts['videos'],
                    'formatted' => number_format($counts['videos'], 0, ',', '.'),
                ],
            ],
        ];
    }

    /**
     * Format metadata publik kartu album secara konsisten untuk Alpine.js & JSON endpoint.
     *
     * @return array{
     *     id: int,
     *     title: string,
     *     slug: string,
     *     url: string,
     *     cover_url: ?string,
     *     category_name: string,
     *     category_slug: string,
     *     event_date_iso: string,
     *     formatted_event_date: string,
     *     photos_count: int
     * }
     */
    public function serializeAlbumCard(Album $album): array
    {
        $photosCount = (int) ($album->photos_count ?? 0);

        return [
            'id' => (int) $album->id,
            'title' => $album->title,
            'slug' => $album->slug,
            'url' => $this->resolveAlbumShowUrl($album->slug),
            'cover_url' => $album->cover_url,
            'category_name' => $album->category?->name ?? 'Dokumentasi',
            'category_slug' => $album->category?->slug ?? '',
            'event_date_iso' => $album->event_date?->format('Y-m-d') ?? '',
            'formatted_event_date' => $album->formatted_event_date ?? '',
            'photos_count' => $photosCount,
        ];
    }

    /**
     * Format metadata Highlight Instagram aman untuk Modal Pratinjau & Embed on-demand (FR-08).
     *
     * @return array<string, mixed>
     */
    public function serializeInstagramHighlight(InstagramHighlight $highlight, string $handle): array
    {
        $parsed = $this->instagramEmbedService->parsePost($highlight->post_url);
        $trimmedCaption = trim((string) ($highlight->caption ?? ''));
        $trackUrl = Route::has('go.instagram.highlight')
            ? route('go.instagram.highlight', ['highlight' => $highlight->id])
            : ($parsed['canonical_url'] ?? $highlight->post_url);

        return [
            'id' => (int) $highlight->id,
            'post_type' => $highlight->post_type?->value ?? 'post',
            'post_type_label' => $highlight->post_type_label,
            'caption' => $trimmedCaption,
            'alt' => $trimmedCaption !== ''
                ? Str::limit($trimmedCaption, 110)
                : sprintf('Unggahan %s %s', $highlight->post_type_label, $handle),
            'thumbnail_url' => $highlight->thumbnail_url,
            'formatted_posted_at' => $highlight->formatted_posted_at ?? '',
            'posted_at_iso' => $highlight->posted_at?->format('Y-m-d') ?? '',
            'post_url' => $parsed['canonical_url'] ?? $highlight->post_url,
            'track_url' => $trackUrl,
            'embed_iframe_url' => $parsed['embed_iframe_url'] ?? null,
        ];
    }

    /**
     * Format metadata video aman untuk modal Facade Video Player (autoplay URL telah lolos whitelist).
     *
     * @return array<string, mixed>
     */
    public function serializeVideoItem(Video $video): array
    {
        return [
            'id' => (int) $video->id,
            'title' => $video->title,
            'category_label' => trim((string) ($video->category_label ?? '')),
            'duration' => trim((string) ($video->duration ?? '')),
            'creator_role' => trim((string) ($video->creator_role ?? '')),
            'synopsis' => trim((string) ($video->synopsis ?? '')),
            'provider' => $video->provider ?? '',
            'provider_label' => $video->provider_label ?? '',
            'release_date' => $video->created_at?->translatedFormat('d F Y') ?? '',
            'thumbnail_url' => $video->thumbnail_url,
            'video_file_url' => $video->video_file_url,
            'autoplay_embed_src' => $video->autoplay_embed_src,
            'external_url' => $video->external_url,
        ];
    }

    /**
     * @return array{albums: int, photos: int, videos: int}
     */
    private function getAutoStatsCounts(): array
    {
        /** @var array{albums: int, photos: int, videos: int} $counts */
        $counts = Cache::flexible(
            self::STATS_CACHE_KEY,
            [self::STATS_CACHE_TTL_SECONDS, self::STATS_CACHE_TTL_SECONDS * 2],
            static function (): array {
                $published = PublishStatus::Published->value;

                return [
                    'albums' => Album::query()->published()->count(),
                    'photos' => (int) DB::table('photos')
                        ->join('albums', 'photos.album_id', '=', 'albums.id')
                        ->where('albums.status', $published)
                        ->where('albums.is_cleared_for_public', true)
                        ->count(),
                    'videos' => Video::query()->published()->count(),
                ];
            }
        );

        return $counts;
    }

    /**
     * Ringkas narasi Tentang Website di Beranda maksimal 2 paragraf pembuka agar tetap ringkas
     * dan mendorong pengunjung membaca selengkapnya di halaman dedikasi /tentang.
     *
     * @param  list<string>  $paragraphs
     * @return list<string>
     */
    private function summarizeAboutParagraphs(array $paragraphs): array
    {
        if ($paragraphs === []) {
            return [];
        }

        $selected = array_slice($paragraphs, 0, 2);
        $maxTotalChars = 460;
        $accumulated = 0;
        $summary = [];

        foreach ($selected as $paragraph) {
            $remaining = $maxTotalChars - $accumulated;
            if ($remaining <= 60) {
                break;
            }

            if (mb_strlen($paragraph) > $remaining) {
                $summary[] = Str::limit($paragraph, $remaining);
                break;
            }

            $summary[] = $paragraph;
            $accumulated += mb_strlen($paragraph);
        }

        return $summary;
    }

    /**
     * Prioritaskan 1–3 gambar Hero dari site_settings; jika ketiganya kosong,
     * tampilkan hingga 3 foto sampul album terpublikasi terbaru sebagai kolase editorial.
     *
     * @param  array<string, string>  $settings
     * @param  Collection<int, Album>  $albums
     * @return list<array{url: string, alt: string, source: 'settings'|'album_fallback'}>
     */
    private function resolveHeroImages(array $settings, Collection $albums): array
    {
        $slotConfigs = [
            'hero_image_path' => $settings['hero_title'],
            'hero_collage_image_2_path' => $settings['site_name'].' - dokumentasi kegiatan',
            'hero_collage_image_3_path' => $settings['site_name'].' - arsip visual pembinaan',
        ];

        $uploadedImages = [];
        foreach ($slotConfigs as $key => $altText) {
            $url = $this->resolveMediaUrl($settings[$key] ?? null);
            if ($url !== null) {
                $uploadedImages[] = [
                    'url' => $url,
                    'alt' => $altText,
                    'source' => 'settings',
                ];
            }
        }

        if ($uploadedImages !== []) {
            return $uploadedImages;
        }

        $fallbackImages = [];
        foreach ($albums as $album) {
            $coverUrl = $album->cover_url;
            if ($coverUrl !== null && trim($coverUrl) !== '') {
                $fallbackImages[] = [
                    'url' => $coverUrl,
                    'alt' => $album->title,
                    'source' => 'album_fallback',
                ];
            }

            if (count($fallbackImages) >= 3) {
                break;
            }
        }

        return $fallbackImages;
    }

    /**
     * Ekstrak daftar unik category_label dari daftar Video Lainnya beserta jumlah masing-masing.
     *
     * @param  Collection<int, Video>  $videos
     * @return list<array{label: string, count: int}>
     */
    private function extractVideoCategories(Collection $videos): array
    {
        $counts = [];

        foreach ($videos as $video) {
            $label = trim((string) ($video->category_label ?? ''));
            if ($label === '') {
                continue;
            }

            $counts[$label] = ($counts[$label] ?? 0) + 1;
        }

        ksort($counts, SORT_NATURAL | SORT_FLAG_CASE);

        $categories = [];
        foreach ($counts as $label => $count) {
            $categories[] = [
                'label' => $label,
                'count' => $count,
            ];
        }

        return $categories;
    }

    private function resolveGalleryArchiveUrl(?string $categorySlug = null): string
    {
        $base = Route::has('gallery.index') ? route('gallery.index') : url('/galeri');

        if (is_string($categorySlug) && trim($categorySlug) !== '') {
            return $base.'?'.http_build_query(['kategori' => trim($categorySlug)]);
        }

        return $base;
    }

    private function resolveAlbumShowUrl(string $slug): string
    {
        return Route::has('gallery.show')
            ? route('gallery.show', ['slug' => $slug])
            : url('/galeri/'.rawurlencode($slug));
    }
}
