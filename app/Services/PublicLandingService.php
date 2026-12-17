<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Video;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicLandingService
{
    public const STATS_CACHE_KEY = 'lapas_humas.public.auto_stats';

    private const STATS_CACHE_TTL_SECONDS = 300;

    public const INITIAL_ALBUMS_LIMIT = 6;

    public const INSTAGRAM_LIMIT = 9;

    public const VIDEOS_LIMIT = 13;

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
     * Hapus cache statistik otomatis halaman publik setiap kali konten dipublikasikan/diubah/dihapus.
     */
    public static function clearStatsCache(): void
    {
        Cache::forget(self::STATS_CACHE_KEY);
    }

    /**
     * Siapkan seluruh data 8 section Landing Page Publik (GET /) secara efisien (0 N+1 query).
     *
     * @return array<string, mixed>
     */
    public function getLandingData(): array
    {
        $settings = $this->resolveSettings();
        $stats = $this->getPublishedStats($settings);

        $categories = Category::query()
            ->ordered()
            ->withCount('publishedAlbums')
            ->get(['id', 'name', 'slug', 'sort_order']);

        $albums = Album::query()
            ->published()
            ->with('category:id,name,slug')
            ->withCount('photos')
            ->ordered()
            ->limit(self::INITIAL_ALBUMS_LIMIT)
            ->get();

        // Setiap album terpublikasi memiliki FK category_id wajib, sehingga penjumlahan
        // published_albums_count memberi total akurat tanpa tambahan query COUNT terpisah.
        $totalPublishedAlbums = (int) $categories->sum('published_albums_count');

        $instagramHighlights = InstagramHighlight::query()
            ->published()
            ->ordered()
            ->limit(self::INSTAGRAM_LIMIT)
            ->get();

        $publishedVideos = Video::query()
            ->published()
            ->ordered()
            ->limit(self::VIDEOS_LIMIT)
            ->get();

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
        $instagramUrl = $settings['instagram_url'];
        $instagramProfileHref = Route::has('go.instagram.profile')
            ? route('go.instagram.profile')
            : $instagramUrl;

        $aboutDescription = trim((string) ($settings['about_description'] ?? ''));
        $aboutParagraphs = $aboutDescription !== ''
            ? array_values(array_filter(
                array_map(static fn (string $line): string => trim($line), preg_split('/\R+/', $aboutDescription) ?: []),
                static fn (string $line): bool => $line !== ''
            ))
            : [];

        $firstHeroUrl = is_string($heroImages[0]['url'] ?? null) ? $heroImages[0]['url'] : null;
        $ogImageUrl = $this->resolveAbsoluteMediaUrl($settings['seo_og_image_path'] ?? null)
            ?? $this->resolveAbsoluteMediaUrl($settings['hero_image_path'] ?? null)
            ?? ($firstHeroUrl !== null
                ? (Str::startsWith($firstHeroUrl, ['http://', 'https://']) ? $firstHeroUrl : url($firstHeroUrl))
                : null);

        $seoTitle = $settings['seo_meta_title'] !== '' ? $settings['seo_meta_title'] : $settings['site_name'];
        $seoDescription = $settings['seo_meta_description'] !== '' ? $settings['seo_meta_description'] : $settings['hero_subtitle'];

        return [
            'settings' => $settings,
            'seo' => [
                'title' => $seoTitle,
                'description' => Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($seoDescription))), 155),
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
                'images' => $heroImages,
            ],
            'stats' => $stats,
            'gallery' => [
                'title' => $settings['gallery_section_title'],
                'subtitle' => $settings['gallery_section_subtitle'],
                'categories' => $categories,
                'albums' => $albums,
                'total_published' => $totalPublishedAlbums,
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
                'credit' => $settings['about_credit'],
                'publication_notice' => $settings['about_publication_notice'],
                'image_url' => $this->resolveMediaUrl($settings['about_image_path'] ?? null),
            ],
        ];
    }

    /**
     * Ambil daftar album publik berdasarkan kategori untuk endpoint filter kategori landing page.
     *
     * @return array{
     *     active_category: string,
     *     category_name: ?string,
     *     total_in_category: int,
     *     archive_url: string,
     *     albums: list<array<string, mixed>>
     * }
     */
    public function getAlbumsForCategory(?string $categorySlug, int $limit = self::INITIAL_ALBUMS_LIMIT): array
    {
        $normalizedSlug = is_string($categorySlug) ? strtolower(trim($categorySlug)) : '';
        $boundedLimit = max(1, min(12, $limit));
        $baseQuery = Album::query()->published();

        $activeCategory = 'all';
        $categoryName = null;
        $archiveUrl = $this->resolveGalleryArchiveUrl();

        if ($normalizedSlug !== '' && $normalizedSlug !== 'all') {
            $category = Category::query()
                ->where('slug', $normalizedSlug)
                ->first(['id', 'name', 'slug']);

            if ($category === null) {
                return [
                    'active_category' => $normalizedSlug,
                    'category_name' => null,
                    'total_in_category' => 0,
                    'archive_url' => $archiveUrl,
                    'albums' => [],
                ];
            }

            $activeCategory = $category->slug;
            $categoryName = $category->name;
            $archiveUrl = $this->resolveGalleryArchiveUrl($category->slug);
            $baseQuery->where('category_id', $category->id);
        }

        $totalInCategory = (clone $baseQuery)->count();

        $albums = $baseQuery
            ->with('category:id,name,slug')
            ->withCount('photos')
            ->ordered()
            ->limit($boundedLimit)
            ->get();

        return [
            'active_category' => $activeCategory,
            'category_name' => $categoryName,
            'total_in_category' => $totalInCategory,
            'archive_url' => $archiveUrl,
            'albums' => $albums
                ->map(fn (Album $album): array => $this->serializeAlbumCard($album))
                ->values()
                ->all(),
        ];
    }

    /**
     * Hitung pita statistik (otomatis ter-cache dari DB atau override manual dari site_settings).
     *
     * @param  array<string, string>|null  $settings
     * @return array{
     *     mode: 'auto'|'manual',
     *     items: list<array{key: string, label: string, value: int, formatted: string}>
     * }
     */
    public function getPublishedStats(?array $settings = null): array
    {
        $resolvedSettings = $settings ?? $this->resolveSettings();
        $mode = strtolower(trim($resolvedSettings['stats_mode'] ?? 'auto')) === 'manual' ? 'manual' : 'auto';

        if ($mode === 'manual') {
            $counts = [
                'albums' => max(0, (int) ($resolvedSettings['stats_albums_manual'] ?? 0)),
                'photos' => max(0, (int) ($resolvedSettings['stats_photos_manual'] ?? 0)),
                'videos' => max(0, (int) ($resolvedSettings['stats_videos_manual'] ?? 0)),
            ];
        } else {
            $counts = $this->getAutoStatsCounts();
        }

        return [
            'mode' => $mode,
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
            'provider_label' => $video->provider_label ?? '',
            'release_date' => $video->created_at?->translatedFormat('d F Y') ?? '',
            'thumbnail_url' => $video->thumbnail_url,
            'autoplay_embed_src' => $video->autoplay_embed_src,
        ];
    }

    /**
     * @return array{albums: int, photos: int, videos: int}
     */
    private function getAutoStatsCounts(): array
    {
        /** @var array{albums: int, photos: int, videos: int} $counts */
        $counts = Cache::remember(
            self::STATS_CACHE_KEY,
            self::STATS_CACHE_TTL_SECONDS,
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
     * Gabungkan nilai cache site_settings dengan default resmi SiteSettingSeeder.
     *
     * @return array<string, string>
     */
    private function resolveSettings(): array
    {
        $defaults = SiteSettingSeeder::defaults();
        $stored = $this->siteSettingService->allCached();
        $resolved = [];

        foreach ($defaults as $key => $config) {
            $defaultVal = $config['value'] !== null ? (string) $config['value'] : '';

            if (array_key_exists($key, $stored)) {
                $candidate = $stored[$key] !== null ? trim((string) $stored[$key]) : '';

                if ($candidate === '' && in_array($key, self::REQUIRED_TEXT_KEYS, true)) {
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
            'hero_collage_image_2_path' => $settings['site_name'].' — dokumentasi kegiatan',
            'hero_collage_image_3_path' => $settings['site_name'].' — arsip visual pembinaan',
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

    private function resolveMediaUrl(?string $path): ?string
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

    private function resolveAbsoluteMediaUrl(?string $path): ?string
    {
        $url = $this->resolveMediaUrl($path);
        if ($url === null) {
            return null;
        }

        return Str::startsWith($url, ['http://', 'https://']) ? $url : url($url);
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
