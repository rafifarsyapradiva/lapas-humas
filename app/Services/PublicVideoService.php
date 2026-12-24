<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Video;
use App\Services\Concerns\ResolvesPublicSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;

class PublicVideoService
{
    use ResolvesPublicSettings;

    public const PER_PAGE = 8;

    private const MAX_SEARCH_LENGTH = 100;

    private const MAX_CATEGORY_LENGTH = 80;

    /**
     * @var list<string>
     */
    private const REQUIRED_TEXT_KEYS = [
        'site_name',
        'video_section_title',
    ];

    public function __construct(
        private readonly SiteSettingService $siteSettingService,
        private readonly PublicLandingService $landingService
    ) {}

    /**
     * Siapkan data halaman Galeri Video Karya Publik (GET /video) secara aman dan bebas N+1 query.
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function getIndexData(array $rawFilters, int $page = 1): array
    {
        $settings = $this->resolvePublicSettings($this->siteSettingService, self::REQUIRED_TEXT_KEYS);

        $rawCategory = is_string($rawFilters['kategori'] ?? null)
            ? trim($rawFilters['kategori'])
            : '';
        $rawCategory = Str::substr($rawCategory, 0, self::MAX_CATEGORY_LENGTH);

        $keyword = is_string($rawFilters['q'] ?? null)
            ? trim($rawFilters['q'])
            : '';
        $keyword = Str::substr($keyword, 0, self::MAX_SEARCH_LENGTH);

        $rawSort = is_string($rawFilters['urut'] ?? null)
            ? strtolower(trim($rawFilters['urut']))
            : 'kurasi';
        $sort = in_array($rawSort, ['kurasi', 'terbaru', 'terlama'], true) ? $rawSort : 'kurasi';

        // 1 query agregasi tunggal ter-cache untuk menghitung total video publik + daftar kategori unik & jumlahnya.
        $categoryRows = PublicCacheService::remember(
            PublicCacheService::DOMAIN_VIDEO,
            'category_counts',
            static fn (): array => Video::query()
                ->published()
                ->toBase()
                ->selectRaw('category_label as normalized_category, COUNT(*) as aggregate')
                ->groupBy('category_label')
                ->get()
                ->all()
        );

        $totalPublished = 0;
        $categoryCounts = [];

        foreach ($categoryRows as $row) {
            $count = (int) ($row->aggregate ?? 0);
            $totalPublished += $count;

            $label = trim((string) ($row->normalized_category ?? ''));
            if ($label !== '') {
                $categoryCounts[$label] = ($categoryCounts[$label] ?? 0) + $count;
            }
        }

        ksort($categoryCounts, SORT_NATURAL | SORT_FLAG_CASE);

        $categories = [];
        $activeCategory = null;
        $rawCategoryLower = mb_strtolower($rawCategory);

        foreach ($categoryCounts as $label => $count) {
            $categories[] = [
                'label' => $label,
                'count' => $count,
            ];

            if ($rawCategory !== '' && $activeCategory === null && mb_strtolower($label) === $rawCategoryLower) {
                $activeCategory = $label;
            }
        }

        $isUnknownCategory = $rawCategory !== '' && $activeCategory === null;
        $hasActiveFilters = $rawCategory !== '' || $keyword !== '' || $sort !== 'kurasi';
        $currentPage = max(1, $page);

        $videoColumns = [
            'id', 'title', 'slug', 'category_label', 'embed_url', 'video_path',
            'thumbnail_path', 'duration', 'creator_role', 'synopsis',
            'is_featured', 'sort_order', 'created_at',
        ];

        // Panggung Video Unggulan tampil penuh pada halaman 1 saat belum ada filter/pencarian aktif (ter-cache).
        $featuredVideo = null;
        if (! $hasActiveFilters && $currentPage === 1 && $totalPublished > 0) {
            $featuredVideo = PublicCacheService::remember(
                PublicCacheService::DOMAIN_VIDEO,
                'featured_video',
                static fn (): ?Video => Video::query()
                    ->published()
                    ->select($videoColumns)
                    ->orderByDesc('is_featured')
                    ->orderByDesc('id')
                    ->first()
            );
        }

        $videosQuery = Video::query()
            ->published()
            ->select($videoColumns);

        if (! $hasActiveFilters && ! $isUnknownCategory) {
            $featuredId = $featuredVideo?->id;
            /** @var array{items: \Illuminate\Support\Collection<int, Video>, total: int} $cachedPage */
            $cachedPage = PublicCacheService::remember(
                PublicCacheService::DOMAIN_VIDEO,
                'index_default.p'.min($currentPage, 500).'.f'.($featuredId ?? 0),
                static function () use ($videosQuery, $featuredId, $currentPage): array {
                    if ($featuredId !== null) {
                        $videosQuery->whereKeyNot($featuredId);
                    }
                    $total = (clone $videosQuery)->count();
                    $items = $total > 0
                        ? $videosQuery->ordered()->forPage($currentPage, self::PER_PAGE)->get()
                        : collect();

                    return [
                        'items' => $items,
                        'total' => $total,
                    ];
                }
            );

            $videos = (new LengthAwarePaginator(
                $cachedPage['items'],
                $cachedPage['total'],
                self::PER_PAGE,
                $currentPage,
                [
                    'path' => Paginator::resolveCurrentPath(),
                    'pageName' => 'page',
                ]
            ))->withQueryString();
        } else {
            if ($isUnknownCategory) {
                $videosQuery->whereRaw('1 = 0');
            } else {
                if ($featuredVideo !== null) {
                    // Kecualikan Video Unggulan dari grid "Video Lainnya" pada tampilan default agar tidak duplikat.
                    $videosQuery->whereKeyNot($featuredVideo->id);
                }

                if ($activeCategory !== null) {
                    $videosQuery->where('category_label', $activeCategory);
                }

                if ($keyword !== '') {
                    $pattern = '%'.$this->escapeLikeKeyword($keyword).'%';

                    $videosQuery->where(static function (Builder $subQuery) use ($pattern): void {
                        $subQuery
                            ->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereRaw("synopsis LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereRaw("creator_role LIKE ? ESCAPE '!'", [$pattern]);
                    });
                }

                if ($sort === 'terbaru') {
                    $videosQuery
                        ->orderByDesc('created_at')
                        ->orderByDesc('id');
                } elseif ($sort === 'terlama') {
                    $videosQuery
                        ->orderBy('created_at')
                        ->orderBy('id');
                } else {
                    $videosQuery->ordered();
                }
            }

            $videos = $videosQuery
                ->paginate(self::PER_PAGE)
                ->withQueryString();
        }

        $videosJson = $videos->getCollection()
            ->map(fn (Video $video): array => $this->landingService->serializeVideoItem($video))
            ->values()
            ->all();

        $siteName = $settings['site_name'];
        $seoTitle = $this->buildSeoTitle($settings['video_section_title'], $siteName, $activeCategory, $keyword);
        $seoDescription = $this->buildSeoDescription($settings, $activeCategory, $keyword);
        $canonicalUrl = route('video.index', $activeCategory !== null ? ['kategori' => $activeCategory] : []);

        /** @var Video|null $firstGridVideo */
        $firstGridVideo = $videos->getCollection()->first();
        $ogImageUrl = $this->resolveAbsoluteMediaUrl($settings['seo_og_image_path'] ?? null)
            ?? $this->resolveAbsoluteMediaUrl($settings['hero_image_path'] ?? null)
            ?? $this->toAbsoluteUrl($featuredVideo?->thumbnail_url)
            ?? $this->toAbsoluteUrl($firstGridVideo?->thumbnail_url);

        return [
            'settings' => $settings,
            'seo' => [
                'title' => $seoTitle,
                'description' => $seoDescription,
                'canonical' => $canonicalUrl,
                'og_image' => $ogImageUrl ?? '',
                'og_image_alt' => $seoTitle,
            ],
            'video' => [
                'title' => $settings['video_section_title'],
                'subtitle' => $settings['video_section_subtitle'],
                'featured' => $featuredVideo,
                'items' => $videos,
                'items_json' => $videosJson,
                'total_published' => $totalPublished,
            ],
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'filters' => [
                'kategori' => $activeCategory ?? '',
                'raw_kategori' => $rawCategory,
                'q' => $keyword,
                'urut' => $sort,
                'has_active' => $hasActiveFilters,
                'is_unknown_category' => $isUnknownCategory,
            ],
        ];
    }

    private function buildSeoTitle(
        string $sectionTitle,
        string $siteName,
        ?string $activeCategory,
        string $keyword
    ): string {
        if ($activeCategory !== null && $keyword !== '') {
            return sprintf('Pencarian "%s" (%s) | %s %s', $keyword, $activeCategory, $sectionTitle, $siteName);
        }

        if ($activeCategory !== null) {
            return sprintf('Video %s | %s', $activeCategory, $siteName);
        }

        if ($keyword !== '') {
            return sprintf('Pencarian "%s" | %s %s', $keyword, $sectionTitle, $siteName);
        }

        return sprintf('%s | %s', $sectionTitle, $siteName);
    }

    /**
     * @param  array<string, string>  $settings
     */
    private function buildSeoDescription(
        array $settings,
        ?string $activeCategory,
        string $keyword
    ): string {
        if ($activeCategory !== null && $keyword !== '') {
            return $this->formatSeoDescription(sprintf(
                'Hasil pencarian karya video kategori %s untuk kata kunci "%s" di %s.',
                $activeCategory,
                $keyword,
                $settings['site_name']
            ), 152);
        }

        if ($activeCategory !== null) {
            return $this->formatSeoDescription(sprintf(
                'Koleksi karya video kategori %s dari %s.',
                $activeCategory,
                $settings['site_name']
            ), 152);
        }

        if ($keyword !== '') {
            return $this->formatSeoDescription(sprintf(
                'Hasil pencarian galeri video untuk kata kunci "%s" di %s.',
                $keyword,
                $settings['site_name']
            ), 152);
        }

        $fallback = $settings['video_section_subtitle'] !== ''
            ? $settings['video_section_subtitle']
            : $settings['seo_meta_description'];

        return $this->formatSeoDescription($fallback, 152);
    }
}
