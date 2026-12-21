<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Concerns\ResolvesPublicSettings;
use Illuminate\Support\Facades\Route;

class PublicAboutService
{
    use ResolvesPublicSettings;

    /**
     * @var list<string>
     */
    private const REQUIRED_TEXT_KEYS = [
        'site_name',
        'about_title',
        'instagram_handle',
        'instagram_url',
        'gallery_section_title',
        'instagram_section_title',
        'video_section_title',
        'stats_albums_label',
        'stats_photos_label',
        'stats_videos_label',
    ];

    public function __construct(
        private readonly SiteSettingService $siteSettingService,
        private readonly PublicLandingService $landingService
    ) {}

    /**
     * Siapkan seluruh data halaman Tentang Website & Catatan Publikasi (GET /tentang)
     * 100% dari site_settings ter-cache & statistik ter-cache (0 query SQL saat cache hangat).
     *
     * @return array<string, mixed>
     */
    public function getAboutData(): array
    {
        $settings = $this->resolvePublicSettings($this->siteSettingService, self::REQUIRED_TEXT_KEYS);
        $stats = $this->landingService->getPublishedStats($settings);

        $paragraphs = $this->splitParagraphs($settings['about_description'] ?? '');
        $aboutImageUrl = $this->resolveMediaUrl($settings['about_image_path'] ?? null);

        $instagramHandle = $settings['instagram_handle'];
        $instagramUrl = $settings['instagram_url'];
        $instagramProfileHref = Route::has('go.instagram.profile')
            ? route('go.instagram.profile')
            : $instagramUrl;

        $contactEmail = $settings['contact_email'];
        $contactWhatsapp = $settings['contact_whatsapp'];
        $contactWhatsappDigits = preg_replace('/\D+/', '', $contactWhatsapp) ?? '';
        $contactAddress = $settings['contact_address'];
        $footerDisclaimer = $settings['footer_disclaimer'];

        $seoTitle = sprintf('%s | %s', $settings['about_title'], $settings['site_name']);
        $seoDescSource = $paragraphs !== []
            ? implode(' ', $paragraphs)
            : ($settings['about_publication_notice'] !== '' ? $settings['about_publication_notice'] : $settings['seo_meta_description']);

        $ogImageUrl = $this->resolveAbsoluteMediaUrl($settings['seo_og_image_path'] ?? null)
            ?? $this->resolveAbsoluteMediaUrl($settings['about_image_path'] ?? null)
            ?? $this->resolveAbsoluteMediaUrl($settings['hero_image_path'] ?? null);

        $exploreLinks = [
            [
                'eyebrow' => 'Foto Acara',
                'title' => $settings['gallery_section_title'],
                'description' => $settings['gallery_section_subtitle'],
                'href' => Route::has('gallery.index') ? route('gallery.index') : url('/galeri'),
            ],
            [
                'eyebrow' => $instagramHandle,
                'title' => $settings['instagram_section_title'],
                'description' => $settings['instagram_section_description'],
                'href' => Route::has('instagram.index') ? route('instagram.index') : url('/instagram'),
            ],
            [
                'eyebrow' => 'Audio Visual',
                'title' => $settings['video_section_title'],
                'description' => $settings['video_section_subtitle'],
                'href' => Route::has('video.index') ? route('video.index') : url('/video'),
            ],
        ];

        return [
            'settings' => $settings,
            'seo' => [
                'title' => $seoTitle,
                'description' => $this->formatSeoDescription($seoDescSource, 155),
                'canonical' => route('about.index'),
                'og_image' => $ogImageUrl ?? '',
                'og_image_alt' => $seoTitle,
            ],
            'about' => [
                'title' => $settings['about_title'],
                'tagline' => $settings['site_tagline'],
                'paragraphs' => $paragraphs,
                'credit' => $settings['about_credit'],
                'publication_notice' => $settings['about_publication_notice'],
                'image_url' => $aboutImageUrl,
            ],
            'stats' => $stats,
            'channels' => [
                'instagram_handle' => $instagramHandle,
                'instagram_url' => $instagramUrl,
                'instagram_profile_href' => $instagramProfileHref,
                'contact_email' => $contactEmail,
                'contact_whatsapp' => $contactWhatsapp,
                'contact_whatsapp_digits' => $contactWhatsappDigits,
                'contact_address' => $contactAddress,
                'footer_disclaimer' => $footerDisclaimer,
            ],
            'exploreLinks' => $exploreLinks,
        ];
    }
}
