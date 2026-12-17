<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Album;
use App\Models\Category;
use App\Models\Photo;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicGalleryService
{
    public const PER_PAGE = 12;

    public const RELATED_ALBUMS_LIMIT = 3;

    private const MAX_SEARCH_LENGTH = 100;

    private const MAX_CATEGORY_SLUG_LENGTH = 120;

    /**
     * Key teks esensial yang wajib memiliki fallback ke default SiteSettingSeeder.
     *
     * @var list<string>
     */
    private const REQUIRED_TEXT_KEYS = [
        'site_name',
        'gallery_section_title',
        'gallery_section_subtitle',
    ];

    public function __construct(
        private readonly SiteSettingService $siteSettingService
    ) {}

    /**
     * Siapkan seluruh data halaman Arsip Galeri Publik (GET /galeri) secara aman dan bebas N+1 query.
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function getArchiveData(array $rawFilters): array
    {
        $settings = $this->resolveSettings();

        $rawCategory = is_string($rawFilters['kategori'] ?? null)
            ? strtolower(trim($rawFilters['kategori']))
            : '';
        $hasValidCategoryFormat = $rawCategory !== ''
            && strlen($rawCategory) <= self::MAX_CATEGORY_SLUG_LENGTH
            && preg_match('/^[a-z0-9-]+$/', $rawCategory) === 1;

        $keyword = is_string($rawFilters['q'] ?? null)
            ? trim($rawFilters['q'])
            : '';
        $keyword = Str::substr($keyword, 0, self::MAX_SEARCH_LENGTH);

        $rawSort = is_string($rawFilters['urut'] ?? null)
            ? strtolower(trim($rawFilters['urut']))
            : 'terbaru';
        $sort = in_array($rawSort, ['terbaru', 'terlama'], true) ? $rawSort : 'terbaru';

        $categories = Category::query()
            ->ordered()
            ->withCount('publishedAlbums')
            ->get(['id', 'name', 'slug', 'description', 'sort_order']);

        $totalPublishedAlbums = (int) $categories->sum('published_albums_count');

        /** @var Category|null $activeCategory */
        $activeCategory = $hasValidCategoryFormat
            ? $categories->firstWhere('slug', $rawCategory)
            : null;

        $isUnknownCategory = $rawCategory !== '' && $activeCategory === null;

        $albumsQuery = Album::query()
            ->published()
            ->with('category:id,name,slug')
            ->withCount('photos');

        if ($isUnknownCategory) {
            // Kategori yang tidak dikenal di URL harus menampilkan hasil kosong secara eksplisit.
            $albumsQuery->whereRaw('1 = 0');
        } else {
            if ($activeCategory !== null) {
                $albumsQuery->where('category_id', $activeCategory->id);
            }

            if ($keyword !== '') {
                // Gunakan ESCAPE '!' (ANSI SQL) agar escape wildcard % dan _ konsisten di MySQL & SQLite.
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
                $pattern = '%'.$escaped.'%';

                $albumsQuery->where(static function (Builder $subQuery) use ($pattern): void {
                    $subQuery
                        ->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern]);
                });
            }

            if ($sort === 'terlama') {
                $albumsQuery
                    ->orderBy('event_date')
                    ->orderBy('id');
            } else {
                $albumsQuery->ordered();
            }
        }

        $albums = $albumsQuery
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $siteName = $settings['site_name'];
        $seoTitle = $this->buildArchiveSeoTitle($siteName, $activeCategory, $keyword);
        $seoDescription = $this->buildArchiveSeoDescription($settings, $activeCategory, $keyword);
        $canonicalUrl = route('gallery.index', $activeCategory !== null ? ['kategori' => $activeCategory->slug] : []);

        /** @var Album|null $firstAlbum */
        $firstAlbum = $albums->getCollection()->first();
        $ogImageUrl = $this->resolveAbsoluteMediaUrl($settings['seo_og_image_path'] ?? null)
            ?? $this->resolveAbsoluteMediaUrl($settings['hero_image_path'] ?? null)
            ?? $this->toAbsoluteUrl($firstAlbum?->cover_url);

        return [
            'settings' => $settings,
            'seo' => [
                'title' => $seoTitle,
                'description' => $seoDescription,
                'canonical' => $canonicalUrl,
                'og_image' => $ogImageUrl ?? '',
                'og_image_alt' => $seoTitle,
            ],
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'albums' => $albums,
            'totalPublishedAlbums' => $totalPublishedAlbums,
            'filters' => [
                'kategori' => $activeCategory?->slug ?? '',
                'raw_kategori' => $rawCategory,
                'q' => $keyword,
                'urut' => $sort,
                'has_active' => $rawCategory !== '' || $keyword !== '' || $sort !== 'terbaru',
                'is_unknown_category' => $isUnknownCategory,
            ],
        ];
    }

    /**
     * Siapkan data halaman Detail Album (GET /galeri/{slug}), payload Lightbox, dan hingga 3 album terkait.
     * Album draft atau belum lolos izin publik (is_cleared_for_public = false) otomatis mengembalikan 404.
     *
     * @return array<string, mixed>
     */
    public function getAlbumDetailData(string $slug): array
    {
        $settings = $this->resolveSettings();

        $album = Album::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'category:id,name,slug',
                'photos' => static function ($query): void {
                    $query->ordered();
                },
            ])
            ->firstOrFail();

        $photos = [];
        foreach ($album->photos->values() as $index => $photo) {
            // Bind balik relasi album agar accessor teks alt tidak pernah memicu lazy-load N+1.
            $photo->setRelation('album', $album);

            $number = $index + 1;
            $thumbUrl = $photo->thumb_url;
            $largeUrl = $photo->large_url ?: $thumbUrl;

            $photos[] = [
                'id' => (int) $photo->id,
                'index' => $index,
                'number' => $number,
                'thumb_url' => $thumbUrl,
                'large_url' => $largeUrl,
                'caption' => trim((string) ($photo->caption ?? '')),
                'alt' => $this->resolvePhotoAltText($photo, $album->title, $number),
                'hash' => 'foto-'.$photo->id,
            ];
        }

        // Prioritaskan album terpublikasi dari kategori sama terlebih dahulu, lalu isi sisa kuota dengan terbaru.
        $relatedAlbums = Album::query()
            ->published()
            ->where('id', '!=', $album->id)
            ->with('category:id,name,slug')
            ->withCount('photos')
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$album->category_id])
            ->ordered()
            ->limit(self::RELATED_ALBUMS_LIMIT)
            ->get();

        $descriptionText = trim((string) ($album->description ?? ''));
        $descriptionParagraphs = $descriptionText !== ''
            ? array_values(array_filter(
                array_map(
                    static fn (string $line): string => trim($line),
                    preg_split('/\R+/', $descriptionText) ?: []
                ),
                static fn (string $line): bool => $line !== ''
            ))
            : [];

        $siteName = $settings['site_name'];
        $canonicalUrl = route('gallery.show', ['slug' => $album->slug]);

        $whatsappText = sprintf("%s — %s\n%s", $album->title, $siteName, $canonicalUrl);
        $whatsappShareUrl = 'https://wa.me/?text='.rawurlencode($whatsappText);

        $plainDescription = trim((string) preg_replace('/\s+/', ' ', strip_tags($descriptionText)));
        $seoDescription = $plainDescription !== ''
            ? Str::limit($plainDescription, 152)
            : Str::limit(
                sprintf(
                    'Dokumentasi foto kegiatan %s (%s) — %s.',
                    $album->title,
                    $album->formatted_event_date ?? '',
                    $siteName
                ),
                152
            );

        $firstPhotoLarge = $photos[0]['large_url'] ?? null;
        $ogImageUrl = $this->toAbsoluteUrl($album->cover_url)
            ?? $this->toAbsoluteUrl(is_string($firstPhotoLarge) ? $firstPhotoLarge : null)
            ?? $this->resolveAbsoluteMediaUrl($settings['seo_og_image_path'] ?? null)
            ?? $this->resolveAbsoluteMediaUrl($settings['hero_image_path'] ?? null);

        return [
            'settings' => $settings,
            'album' => $album,
            'descriptionParagraphs' => $descriptionParagraphs,
            'photos' => $photos,
            'relatedAlbums' => $relatedAlbums,
            'canonicalUrl' => $canonicalUrl,
            'whatsappShareUrl' => $whatsappShareUrl,
            'seo' => [
                'title' => sprintf('%s — %s', $album->title, $siteName),
                'description' => $seoDescription,
                'canonical' => $canonicalUrl,
                'og_type' => 'article',
                'og_image' => $ogImageUrl ?? '',
                'og_image_alt' => $album->title,
                'published_time' => $album->event_date?->toIso8601String() ?? '',
            ],
        ];
    }

    /**
     * Resolusi teks alt yang selalu non-kosong dan bermakna untuk setiap foto galeri.
     */
    private function resolvePhotoAltText(Photo $photo, string $albumTitle, int $number): string
    {
        $alt = trim((string) ($photo->alt_text ?? ''));
        if ($alt !== '') {
            return $alt;
        }

        $caption = trim((string) ($photo->caption ?? ''));
        if ($caption !== '') {
            return $caption;
        }

        return sprintf('%s — Foto %d', $albumTitle, $number);
    }

    private function buildArchiveSeoTitle(string $siteName, ?Category $activeCategory, string $keyword): string
    {
        if ($activeCategory !== null && $keyword !== '') {
            return sprintf('Pencarian "%s" (%s) — Arsip Galeri %s', $keyword, $activeCategory->name, $siteName);
        }

        if ($activeCategory !== null) {
            return sprintf('Arsip Foto %s — %s', $activeCategory->name, $siteName);
        }

        if ($keyword !== '') {
            return sprintf('Pencarian "%s" — Arsip Galeri %s', $keyword, $siteName);
        }

        return sprintf('Arsip Galeri Foto — %s', $siteName);
    }

    /**
     * @param  array<string, string>  $settings
     */
    private function buildArchiveSeoDescription(array $settings, ?Category $activeCategory, string $keyword): string
    {
        if ($activeCategory !== null && is_string($activeCategory->description) && trim($activeCategory->description) !== '') {
            return Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($activeCategory->description))), 152);
        }

        if ($activeCategory !== null) {
            return Str::limit(
                sprintf('Arsip album dokumentasi foto kegiatan kategori %s — %s.', $activeCategory->name, $settings['site_name']),
                152
            );
        }

        if ($keyword !== '') {
            return Str::limit(
                sprintf('Hasil pencarian dokumentasi foto untuk kata kunci "%s" di %s.', $keyword, $settings['site_name']),
                152
            );
        }

        $fallback = $settings['gallery_section_subtitle'] !== ''
            ? $settings['gallery_section_subtitle']
            : $settings['seo_meta_description'];

        return Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($fallback))), 152);
    }

    /**
     * Gabungkan site_settings ter-cache dengan nilai default resmi SiteSettingSeeder.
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

    private function resolveAbsoluteMediaUrl(?string $path): ?string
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

        $diskUrl = Storage::disk((string) config('media.disk', 'public'))->url(ltrim($trimmed, '/'));

        return $this->toAbsoluteUrl($diskUrl);
    }

    private function toAbsoluteUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        return Str::startsWith($trimmed, ['http://', 'https://']) ? $trimmed : url($trimmed);
    }
}
