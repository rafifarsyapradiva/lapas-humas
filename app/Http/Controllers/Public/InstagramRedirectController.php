<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\InstagramHighlight;
use App\Services\InstagramEmbedService;
use App\Services\PublicAnalyticsService;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InstagramRedirectController extends Controller
{
    public function __construct(
        private readonly InstagramEmbedService $instagramEmbedService,
        private readonly PublicAnalyticsService $analyticsService,
        private readonly SiteSettingService $siteSettingService
    ) {}

    /**
     * Redirect aman menuju postingan Highlight Instagram yang terpublikasi sambil mencatat klik.
     * Menolak draft, belum lolos izin publik, atau URL non-Instagram (anti open-redirect).
     */
    public function highlight(Request $request, int $highlight): RedirectResponse
    {
        /** @var InstagramHighlight $record */
        $record = InstagramHighlight::query()
            ->published()
            ->findOrFail($highlight);

        $parsed = $this->instagramEmbedService->parsePost($record->post_url);
        if ($parsed === null) {
            abort(404);
        }

        $this->analyticsService->recordHighlightClick($record, $request);

        return redirect()
            ->away($parsed['canonical_url'], 302)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Redirect aman menuju profil Instagram resmi dari site_settings sambil mencatat klik profil.
     * Selalu memvalidasi host whitelist instagram.com sebelum meneruskan (anti open-redirect).
     */
    public function profile(Request $request): RedirectResponse
    {
        $configuredUrl = (string) $this->siteSettingService->get(
            'instagram_url',
            InstagramEmbedService::DEFAULT_PROFILE_URL
        );

        $safeProfileUrl = $this->instagramEmbedService->normalizeProfileUrl($configuredUrl)
            ?? InstagramEmbedService::DEFAULT_PROFILE_URL;

        $this->analyticsService->recordInstagramProfileClick($request);

        return redirect()
            ->away($safeProfileUrl, 302)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
