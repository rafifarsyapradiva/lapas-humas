<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InstagramPostType;
use App\Models\InstagramHighlight;
use App\Services\Concerns\ResolvesPublicSettings;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class PublicInstagramService
{
    use ResolvesPublicSettings;

    public const PER_PAGE = 9;

    private const MAX_SEARCH_LENGTH = 100;

    /**
     * @var list<string>
     */
    private const REQUIRED_TEXT_KEYS = [
        'site_name',
        'instagram_handle',
        'instagram_url',
        'instagram_section_title',
    ];

    public function __construct(
        private readonly SiteSettingService $siteSettingService,
        private readonly PublicLandingService $landingService
    ) {}

    /**
     * Siapkan data halaman Highlight Instagram Publik (GET /instagram) secara aman dan 0 N+1 query.
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function getIndexData(array $rawFilters): array
    {
        $settings = $this->resolvePublicSettings($this->siteSettingService, self::REQUIRED_TEXT_KEYS);

        $rawType = is_string($rawFilters['tipe'] ?? null)
            ? strtolower(trim($rawFilters['tipe']))
            : '';
        $activeType = $rawType !== '' ? InstagramPostType::tryFrom($rawType) : null;
        $isUnknownType = $rawType !== '' && $activeType === null;

        $keyword = is_string($rawFilters['q'] ?? null)
            ? trim($rawFilters['q'])
            : '';
        $keyword = Str::substr($keyword, 0, self::MAX_SEARCH_LENGTH);

        $rawSort = is_string($rawFilters['urut'] ?? null)
            ? strtolower(trim($rawFilters['urut']))
            : 'kurasi';
        $sort = in_array($rawSort, ['kurasi', 'terbaru', 'terlama'], true) ? $rawSort : 'kurasi';

        // 1 query agregasi tunggal ter-cache untuk menghitung total per jenis unggahan yang published & cleared.
        $rawTypeCounts = PublicCacheService::remember(
            PublicCacheService::DOMAIN_INSTAGRAM,
            'type_counts',
            static fn (): array => InstagramHighlight::query()
                ->published()
                ->toBase()
                ->selectRaw('post_type, COUNT(*) as aggregate')
                ->groupBy('post_type')
                ->pluck('aggregate', 'post_type')
                ->all()
        );

        $typeFilters = [];
        $totalPublished = 0;

        foreach (InstagramPostType::cases() as $case) {
            $count = (int) ($rawTypeCounts[$case->value] ?? 0);
            $totalPublished += $count;
            $typeFilters[] = [
                'value' => $case->value,
                'label' => $case->label(),
                'count' => $count,
            ];
        }

        $query = InstagramHighlight::query()
            ->published()
            ->select(['id', 'post_url', 'post_type', 'caption', 'thumbnail_path', 'posted_at', 'sort_order']);

        $isDefaultUnfiltered = ! $isUnknownType
            && $activeType === null
            && $keyword === ''
            && $sort === 'kurasi';

        if ($isDefaultUnfiltered) {
            $currentPage = Paginator::resolveCurrentPage('page');
            /** @var array{items: \Illuminate\Support\Collection<int, InstagramHighlight>, total: int} $cachedPage */
            $cachedPage = PublicCacheService::remember(
                PublicCacheService::DOMAIN_INSTAGRAM,
                'index_default.p'.min($currentPage, 500),
                static function () use ($query, $totalPublished, $currentPage): array {
                    $items = $totalPublished > 0
                        ? $query->ordered()->forPage($currentPage, self::PER_PAGE)->get()
                        : collect();

                    return [
                        'items' => $items,
                        'total' => $totalPublished,
                    ];
                }
            );

            $highlights = (new LengthAwarePaginator(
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
            if ($isUnknownType) {
                // Parameter tipe yang tidak valid pada URL menghasilkan koleksi kosong secara eksplisit.
                $query->whereRaw('1 = 0');
            } else {
                if ($activeType !== null) {
                    $query->where('post_type', $activeType->value);
                }

                if ($keyword !== '') {
                    $pattern = '%'.$this->escapeLikeKeyword($keyword).'%';
                    $query->whereRaw("caption LIKE ? ESCAPE '!'", [$pattern]);
                }

                if ($sort === 'terbaru') {
                    $query
                        ->orderByRaw('CASE WHEN posted_at IS NULL THEN 1 ELSE 0 END')
                        ->orderByDesc('posted_at')
                        ->orderByDesc('id');
                } elseif ($sort === 'terlama') {
                    $query
                        ->orderByRaw('CASE WHEN posted_at IS NULL THEN 1 ELSE 0 END')
                        ->orderBy('posted_at')
                        ->orderBy('id');
                } else {
                    $query->ordered();
                }
            }

            $highlights = $query
                ->paginate(self::PER_PAGE)
                ->withQueryString();
        }

        $handle = $settings['instagram_handle'];
        $instagramUrl = $settings['instagram_url'];
        $profileHref = Route::has('go.instagram.profile')
            ? route('go.instagram.profile')
            : $instagramUrl;

        $highlightsJson = $highlights->getCollection()
            ->map(fn (InstagramHighlight $item): array => $this->landingService->serializeInstagramHighlight($item, $handle))
            ->values()
            ->all();

        $siteName = $settings['site_name'];
        $seoTitle = $this->buildSeoTitle($settings['instagram_section_title'], $siteName, $activeType, $keyword);
        $seoDescription = $this->buildSeoDescription($settings, $activeType, $keyword);
        $canonicalUrl = route('instagram.index', $activeType !== null ? ['tipe' => $activeType->value] : []);

        /** @var InstagramHighlight|null $firstHighlight */
        $firstHighlight = $highlights->getCollection()->first();
        $ogImageUrl = $this->resolveAbsoluteMediaUrl($settings['seo_og_image_path'] ?? null)
            ?? $this->resolveAbsoluteMediaUrl($settings['hero_image_path'] ?? null)
            ?? $this->toAbsoluteUrl($firstHighlight?->thumbnail_url);

        return [
            'settings' => $settings,
            'seo' => [
                'title' => $seoTitle,
                'description' => $seoDescription,
                'canonical' => $canonicalUrl,
                'og_image' => $ogImageUrl ?? '',
                'og_image_alt' => $seoTitle,
            ],
            'instagram' => [
                'handle' => $handle,
                'url' => $instagramUrl,
                'profile_href' => $profileHref,
                'title' => $settings['instagram_section_title'],
                'description' => $settings['instagram_section_description'],
                'highlights' => $highlights,
                'highlights_json' => $highlightsJson,
                'total_published' => $totalPublished,
            ],
            'typeFilters' => $typeFilters,
            'activeType' => $activeType,
            'filters' => [
                'tipe' => $activeType?->value ?? '',
                'raw_tipe' => $rawType,
                'q' => $keyword,
                'urut' => $sort,
                'has_active' => $rawType !== '' || $keyword !== '' || $sort !== 'kurasi',
                'is_unknown_type' => $isUnknownType,
            ],
        ];
    }

    private function buildSeoTitle(
        string $sectionTitle,
        string $siteName,
        ?InstagramPostType $activeType,
        string $keyword
    ): string {
        if ($activeType !== null && $keyword !== '') {
            return sprintf('Pencarian "%s" (%s) | %s %s', $keyword, $activeType->label(), $sectionTitle, $siteName);
        }

        if ($activeType !== null) {
            return sprintf('%s %s | %s', $sectionTitle, $activeType->label(), $siteName);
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
        ?InstagramPostType $activeType,
        string $keyword
    ): string {
        if ($activeType !== null && $keyword !== '') {
            return $this->formatSeoDescription(sprintf(
                'Hasil pencarian unggahan %s %s untuk kata kunci "%s" di %s.',
                $activeType->label(),
                $settings['instagram_handle'],
                $keyword,
                $settings['site_name']
            ), 152);
        }

        if ($activeType !== null) {
            return $this->formatSeoDescription(sprintf(
                'Kurasi unggahan %s pilihan dari akun resmi %s - %s.',
                $activeType->label(),
                $settings['instagram_handle'],
                $settings['site_name']
            ), 152);
        }

        if ($keyword !== '') {
            return $this->formatSeoDescription(sprintf(
                'Hasil pencarian sorotan Instagram %s untuk kata kunci "%s" di %s.',
                $settings['instagram_handle'],
                $keyword,
                $settings['site_name']
            ), 152);
        }

        $fallback = $settings['instagram_section_description'] !== ''
            ? $settings['instagram_section_description']
            : $settings['seo_meta_description'];

        return $this->formatSeoDescription($fallback, 152);
    }
}
