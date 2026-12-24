<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Album;
use App\Models\InstagramHighlight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use function Illuminate\Support\defer;

class PublicAnalyticsService
{
    private const ALBUM_VIEW_SESSION_KEY = 'analytics.viewed_albums';

    private const IG_HIGHLIGHT_CLICK_SESSION_KEY = 'analytics.clicked_instagram_highlights';

    private const IG_PROFILE_CLICK_SESSION_KEY = 'analytics.clicked_instagram_profile';

    /**
     * Jendela deduplikasi per-session agar refresh berulang tidak menggembungkan angka metrik.
     */
    private const ALBUM_VIEW_TTL_SECONDS = 1800; // 30 menit

    private const INSTAGRAM_CLICK_TTL_SECONDS = 300; // 5 menit

    private const MAX_TRACKED_ITEMS_PER_BUCKET = 200;

    private const BOT_USER_AGENT_PATTERN = '/(?:bot|crawler|spider|slurp|whatsapp|facebookexternalhit|facebot|twitterbot|slackbot|telegrambot|linkedinbot|discordbot|preview|curl|wget|python-requests|go-http-client)/i';

    public function __construct(
        private readonly SiteSettingService $siteSettingService
    ) {}

    /**
     * Catat kunjungan halaman detail album (/galeri/{slug}) dengan deduplikasi session
     * dan query increment atomik tanpa menyentuh updated_at maupun mengosongkan cache publik.
     */
    public function recordAlbumView(Album $album, Request $request): bool
    {
        if (! $album->isPublished() || $this->isAutomatedCrawler($request)) {
            return false;
        }

        if (! $this->claimSessionBucketSlot($request, self::ALBUM_VIEW_SESSION_KEY, (string) $album->id, self::ALBUM_VIEW_TTL_SECONDS)) {
            return false;
        }

        $albumId = (int) $album->id;
        defer(static function () use ($albumId): void {
            DB::table('albums')
                ->where('id', $albumId)
                ->increment('views_count');

            AdminDashboardService::clearCache();
        }, name: 'analytics.album-view');

        return true;
    }

    /**
     * Catat klik menuju postingan Highlight Instagram dengan deduplikasi session ringan.
     */
    public function recordHighlightClick(InstagramHighlight $highlight, Request $request): bool
    {
        if (! $highlight->isPublished() || $this->isAutomatedCrawler($request)) {
            return false;
        }

        if (! $this->claimSessionBucketSlot($request, self::IG_HIGHLIGHT_CLICK_SESSION_KEY, (string) $highlight->id, self::INSTAGRAM_CLICK_TTL_SECONDS)) {
            return false;
        }

        $highlightId = (int) $highlight->id;
        defer(static function () use ($highlightId): void {
            DB::table('instagram_highlights')
                ->where('id', $highlightId)
                ->increment('clicks_count');

            AdminDashboardService::clearCache();
        }, name: 'analytics.instagram-highlight-click');

        return true;
    }

    /**
     * Catat klik menuju profil resmi Instagram pada site_settings dengan deduplikasi session ringan.
     */
    public function recordInstagramProfileClick(Request $request): bool
    {
        if ($this->isAutomatedCrawler($request)) {
            return false;
        }

        if (! $this->claimSessionBucketSlot($request, self::IG_PROFILE_CLICK_SESSION_KEY, 'profile', self::INSTAGRAM_CLICK_TTL_SECONDS)) {
            return false;
        }

        $siteSettingService = $this->siteSettingService;
        defer(static function () use ($siteSettingService): void {
            $siteSettingService->increment('instagram_profile_clicks', 1, 'social');
        }, name: 'analytics.instagram-profile-click');

        return true;
    }

    private function isAutomatedCrawler(Request $request): bool
    {
        $userAgent = trim((string) $request->userAgent());
        if ($userAgent === '') {
            return false;
        }

        return preg_match(self::BOT_USER_AGENT_PATTERN, $userAgent) === 1;
    }

    /**
     * Klaim slot deduplikasi di session Laravel secara terukur (memangkas entri kedaluwarsa & membatasi ukuran).
     */
    private function claimSessionBucketSlot(Request $request, string $sessionKey, string $itemKey, int $ttlSeconds): bool
    {
        if (! $request->hasSession()) {
            return true;
        }

        $session = $request->session();
        $now = now()->getTimestamp();
        $rawBucket = $session->get($sessionKey, []);
        $bucket = is_array($rawBucket) ? $rawBucket : [];

        // Buang entri yang telah melewati TTL agar ukuran session tetap ramping.
        $freshBucket = [];
        foreach ($bucket as $key => $recordedAt) {
            if (is_numeric($recordedAt) && ($now - (int) $recordedAt) < $ttlSeconds) {
                $freshBucket[(string) $key] = (int) $recordedAt;
            }
        }

        if (isset($freshBucket[$itemKey])) {
            $session->put($sessionKey, $freshBucket);

            return false;
        }

        $freshBucket[$itemKey] = $now;

        if (count($freshBucket) > self::MAX_TRACKED_ITEMS_PER_BUCKET) {
            asort($freshBucket, SORT_NUMERIC);
            $freshBucket = array_slice($freshBucket, -self::MAX_TRACKED_ITEMS_PER_BUCKET, null, true);
        }

        $session->put($sessionKey, $freshBucket);

        return true;
    }
}
