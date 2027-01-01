<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Controllers\Public\SitemapController;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AdminSiteSettingService
{
    /**
     * Definisi seluruh slot upload gambar pada halaman Pengaturan Situs.
     *
     * @var array<string, array{
     *     setting_key: string,
     *     group: string,
     *     directory: string,
     *     max_width: int,
     *     quality: int,
     *     remove_field: string
     * }>
     */
    public const IMAGE_SLOTS = [
        'site_logo' => [
            'setting_key' => 'site_logo_path',
            'group' => 'hero',
            'directory' => 'settings/logo',
            'max_width' => 800,
            'quality' => 90,
            'remove_field' => 'remove_site_logo',
        ],
        'hero_image' => [
            'setting_key' => 'hero_image_path',
            'group' => 'hero',
            'directory' => 'settings/hero',
            'max_width' => 1600,
            'quality' => 84,
            'remove_field' => 'remove_hero_image',
        ],
        'hero_collage_image_2' => [
            'setting_key' => 'hero_collage_image_2_path',
            'group' => 'hero',
            'directory' => 'settings/hero',
            'max_width' => 1200,
            'quality' => 82,
            'remove_field' => 'remove_hero_collage_image_2',
        ],
        'hero_collage_image_3' => [
            'setting_key' => 'hero_collage_image_3_path',
            'group' => 'hero',
            'directory' => 'settings/hero',
            'max_width' => 1200,
            'quality' => 82,
            'remove_field' => 'remove_hero_collage_image_3',
        ],
        'about_image' => [
            'setting_key' => 'about_image_path',
            'group' => 'about',
            'directory' => 'settings/about',
            'max_width' => 1200,
            'quality' => 82,
            'remove_field' => 'remove_about_image',
        ],
        'seo_og_image' => [
            'setting_key' => 'seo_og_image_path',
            'group' => 'seo',
            'directory' => 'settings/seo',
            'max_width' => 1200,
            'quality' => 84,
            'remove_field' => 'remove_seo_og_image',
        ],
    ];

    /**
     * Pemetaan seluruh key teks/konfigurasi yang dapat dikelola pada form /admin/settings.
     *
     * @var array<string, string>
     */
    public const TEXT_KEY_GROUPS = [
        // Tab 1 — Identitas & Hero
        'site_name' => 'hero',
        'site_tagline' => 'hero',
        'hero_title' => 'hero',
        'hero_subtitle' => 'hero',
        'hero_cta_primary_label' => 'hero',
        'hero_cta_secondary_label' => 'hero',
        'gallery_section_title' => 'hero',
        'gallery_section_subtitle' => 'hero',
        'video_section_title' => 'hero',
        'video_section_subtitle' => 'hero',

        // Tab 2 — Pita Statistik
        'stats_mode' => 'stats',
        'stats_albums_label' => 'stats',
        'stats_albums_manual' => 'stats',
        'stats_photos_label' => 'stats',
        'stats_photos_manual' => 'stats',
        'stats_videos_label' => 'stats',
        'stats_videos_manual' => 'stats',

        // Tab 3 — Tentang & Etika Publikasi
        'about_title' => 'about',
        'about_description' => 'about',
        'about_credit' => 'about',
        'about_publication_notice' => 'about',

        // Tab 4 — Sosial Media & Kontak Footer
        'instagram_handle' => 'social',
        'instagram_url' => 'social',
        'instagram_section_title' => 'social',
        'instagram_section_description' => 'social',
        'contact_email' => 'contact',
        'contact_whatsapp' => 'contact',
        'contact_address' => 'contact',
        'footer_copyright' => 'contact',
        'footer_disclaimer' => 'contact',

        // Tab 5 — SEO & Media
        'seo_meta_title' => 'seo',
        'seo_meta_description' => 'seo',
        'watermark_enabled' => 'media',
        'watermark_text' => 'media',
    ];

    /**
     * Peta scope reset khusus 3 section beranda beserta label flash message-nya.
     *
     * @var array<string, array{keys: list<string>, label: string}>
     */
    public const HOME_SECTION_SCOPES = [
        'documentation' => [
            'keys' => ['gallery_section_title', 'gallery_section_subtitle'],
            'label' => 'Section Dokumentasi',
        ],
        'news' => [
            'keys' => ['instagram_section_title', 'instagram_section_description'],
            'label' => 'Section Berita',
        ],
        'video' => [
            'keys' => ['video_section_title', 'video_section_subtitle'],
            'label' => 'Section Video',
        ],
        'home_sections' => [
            'keys' => [
                'gallery_section_title',
                'gallery_section_subtitle',
                'instagram_section_title',
                'instagram_section_description',
                'video_section_title',
                'video_section_subtitle',
            ],
            'label' => 'ketiga Section Beranda',
        ],
    ];

    /**
     * Key yang sengaja tidak ditimpa ketika admin menjalankan "Reset Pengaturan Teks ke Default".
     *
     * @var list<string>
     */
    private const PRESERVED_ON_RESET_KEYS = [
        'site_logo_path',
        'hero_image_path',
        'hero_collage_image_2_path',
        'hero_collage_image_3_path',
        'about_image_path',
        'seo_og_image_path',
        'instagram_profile_clicks',
    ];

    public function __construct(
        private readonly SiteSettingService $siteSettingService,
        private readonly ImageService $imageService,
        private readonly PublicLandingService $landingService
    ) {}

    /**
     * Siapkan seluruh nilai pengaturan, URL pratinjau gambar aktif, dan metrik otomatis DB
     * untuk halaman editor /admin/settings.
     *
     * @return array{
     *     settings: array<string, string>,
     *     imageUrls: array<string, ?string>,
     *     autoStats: array{albums: int, news: int, videos: int},
     *     maxUploadKb: int
     * }
     */
    public function getEditorState(): array
    {
        $defaults = SiteSettingSeeder::defaults();
        $stored = $this->siteSettingService->allCached();

        $settings = [];
        foreach ($defaults as $key => $config) {
            $rawValue = array_key_exists($key, $stored) ? $stored[$key] : $config['value'];
            $settings[$key] = $rawValue !== null ? (string) $rawValue : '';
        }

        $imageUrls = [];
        foreach (self::IMAGE_SLOTS as $inputName => $slot) {
            $path = $settings[$slot['setting_key']] ?? '';
            $imageUrls[$inputName] = $this->resolveImageUrl($path);
        }

        $autoStats = $this->landingService->getAutoStatsCounts();

        return [
            'settings' => $settings,
            'imageUrls' => $imageUrls,
            'autoStats' => $autoStats,
            'maxUploadKb' => (int) config('media.max_upload_kb', 20480),
        ];
    }

    /**
     * Simpan seluruh pengaturan lintas 5 tab secara atomik, konversi gambar ke WebP bebas EXIF,
     * bersihkan file gambar lama yang diganti/dihapus, dan segarkan cache SiteSettingService.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<string, ?UploadedFile>  $uploadedFiles
     */
    public function update(array $validated, array $uploadedFiles = []): void
    {
        $currentSettings = $this->siteSettingService->allCached();
        $payload = [];

        foreach (self::TEXT_KEY_GROUPS as $key => $group) {
            if (! array_key_exists($key, $validated)) {
                continue;
            }

            $rawValue = $validated[$key];

            if ($key === 'watermark_enabled') {
                $value = filter_var($rawValue, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            } elseif (in_array($key, ['stats_albums_manual', 'stats_photos_manual', 'stats_videos_manual'], true)) {
                $value = (string) max(0, (int) $rawValue);
            } else {
                $trimmed = $rawValue === null ? '' : trim((string) $rawValue);
                $value = $trimmed === '' ? null : $trimmed;
            }

            $payload[$key] = [
                'value' => $value,
                'group' => $group,
            ];
        }

        $newlyWrittenPaths = [];
        $stalePathsToDelete = [];

        try {
            foreach (self::IMAGE_SLOTS as $inputName => $slot) {
                $settingKey = $slot['setting_key'];
                $existingPath = is_string($currentSettings[$settingKey] ?? null)
                    ? trim((string) $currentSettings[$settingKey])
                    : '';

                $uploadedFile = $uploadedFiles[$inputName] ?? null;
                $shouldRemove = filter_var($validated[$slot['remove_field']] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($uploadedFile instanceof UploadedFile) {
                    $storedPath = $this->imageService->processCoverOrThumbnail(
                        file: $uploadedFile,
                        directory: $slot['directory'],
                        maxWidth: $slot['max_width'],
                        quality: $slot['quality'],
                    );

                    $newlyWrittenPaths[] = $storedPath;
                    $payload[$settingKey] = [
                        'value' => $storedPath,
                        'group' => $slot['group'],
                    ];

                    if ($existingPath !== '' && $existingPath !== $storedPath) {
                        $stalePathsToDelete[] = $existingPath;
                    }
                } elseif ($shouldRemove && $existingPath !== '') {
                    $payload[$settingKey] = [
                        'value' => null,
                        'group' => $slot['group'],
                    ];
                    $stalePathsToDelete[] = $existingPath;
                }
            }

            $this->siteSettingService->setMany($payload);
        } catch (Throwable $e) {
            if ($newlyWrittenPaths !== []) {
                $this->imageService->deleteFiles($newlyWrittenPaths);
            }

            throw $e;
        }

        if ($stalePathsToDelete !== []) {
            $this->imageService->deleteFiles($stalePathsToDelete);
        }

        $this->siteSettingService->clearCache();
        SitemapController::clearCache();
    }

    /**
     * Kembalikan seluruh pengaturan teks & konfigurasi ke nilai default SiteSettingSeeder
     * tanpa menghapus file gambar yang telah diunggah maupun metrik klik profil Instagram.
     */
    public function resetTextToDefaults(): void
    {
        $payload = [];

        foreach (SiteSettingSeeder::defaults() as $key => $config) {
            if (in_array($key, self::PRESERVED_ON_RESET_KEYS, true)) {
                continue;
            }

            $payload[$key] = [
                'value' => $config['value'],
                'group' => $config['group'],
            ];
        }

        $this->siteSettingService->setMany($payload);
        $this->siteSettingService->clearCache();
        SitemapController::clearCache();
    }

    /**
     * Kembalikan judul dan subjudul section beranda (satu section atau ketiga section sekaligus) ke default.
     */
    public function resetHomeSectionsToDefaults(string $scope = 'home_sections'): string
    {
        $configScope = self::HOME_SECTION_SCOPES[$scope] ?? self::HOME_SECTION_SCOPES['home_sections'];
        $defaults = SiteSettingSeeder::defaults();
        $payload = [];

        foreach ($configScope['keys'] as $key) {
            if (! isset($defaults[$key])) {
                continue;
            }

            $payload[$key] = [
                'value' => $defaults[$key]['value'],
                'group' => $defaults[$key]['group'],
            ];
        }

        $this->siteSettingService->setMany($payload);
        $this->siteSettingService->clearCache();
        SitemapController::clearCache();

        return $configScope['label'];
    }

    private function resolveImageUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);
        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            return $trimmed;
        }

        return Storage::disk((string) config('media.disk', 'public'))->url(ltrim($trimmed, '/'));
    }
}
