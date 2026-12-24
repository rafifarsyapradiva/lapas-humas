<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\InstagramHighlight;
use App\Models\SiteSetting;
use App\Models\Video;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public const CACHE_KEY = 'lapas_humas.public.sitemap_xml';

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Hapus cache sitemap XML setiap kali data album berubah agar daftar URL publik selalu mutakhir.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Hasilkan XML sitemap dinamis untuk /, /galeri, /instagram, /video, /tentang,
     * dan seluruh /galeri/{slug} yang published & cleared.
     */
    public function __invoke(): Response
    {
        /** @var string $xml */
        $xml = Cache::flexible(
            self::CACHE_KEY,
            [self::CACHE_TTL_SECONDS, self::CACHE_TTL_SECONDS * 2],
            fn (): string => $this->buildXml()
        );

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function buildXml(): string
    {
        $albums = Album::query()
            ->published()
            ->ordered()
            ->get(['slug', 'event_date', 'updated_at']);

        /** @var Carbon|null $latestAlbumLastMod */
        $latestAlbumLastMod = $albums
            ->map(static fn (Album $album): ?Carbon => $album->updated_at ?? $album->event_date)
            ->filter()
            ->sortDesc()
            ->first();

        $latestInstagramRaw = InstagramHighlight::query()->published()->max('updated_at');
        $latestInstagramLastMod = is_string($latestInstagramRaw) && $latestInstagramRaw !== ''
            ? Carbon::parse($latestInstagramRaw)
            : null;

        $latestVideoRaw = Video::query()->published()->max('updated_at');
        $latestVideoLastMod = is_string($latestVideoRaw) && $latestVideoRaw !== ''
            ? Carbon::parse($latestVideoRaw)
            : null;

        $latestAboutRaw = SiteSetting::query()
            ->whereIn('group', ['about', 'contact', 'stats'])
            ->max('updated_at');
        $latestAboutLastMod = is_string($latestAboutRaw) && $latestAboutRaw !== ''
            ? Carbon::parse($latestAboutRaw)
            : null;

        /** @var Carbon|null $overallLatest */
        $overallLatest = collect([
            $latestAlbumLastMod,
            $latestInstagramLastMod,
            $latestVideoLastMod,
            $latestAboutLastMod,
        ])->filter()->sortDesc()->first();

        $fallbackNow = now();
        $rootLastMod = ($overallLatest ?? $fallbackNow)->toAtomString();
        $galleryLastMod = ($latestAlbumLastMod ?? $overallLatest ?? $fallbackNow)->toAtomString();
        $instagramLastMod = ($latestInstagramLastMod ?? $overallLatest ?? $fallbackNow)->toAtomString();
        $videoLastMod = ($latestVideoLastMod ?? $overallLatest ?? $fallbackNow)->toAtomString();
        $aboutLastMod = ($latestAboutLastMod ?? $overallLatest ?? $fallbackNow)->toAtomString();

        $urls = [
            [
                'loc' => route('home'),
                'lastmod' => $rootLastMod,
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
            [
                'loc' => route('gallery.index'),
                'lastmod' => $galleryLastMod,
                'changefreq' => 'daily',
                'priority' => '0.9',
            ],
            [
                'loc' => route('instagram.index'),
                'lastmod' => $instagramLastMod,
                'changefreq' => 'daily',
                'priority' => '0.8',
            ],
            [
                'loc' => route('video.index'),
                'lastmod' => $videoLastMod,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ],
            [
                'loc' => route('about.index'),
                'lastmod' => $aboutLastMod,
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ],
        ];

        foreach ($albums as $album) {
            $lastmod = ($album->updated_at ?? $album->event_date ?? now())->toAtomString();

            $urls[] = [
                'loc' => route('gallery.show', ['slug' => $album->slug]),
                'lastmod' => $lastmod,
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ];
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lastmod = htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $changefreq = htmlspecialchars($entry['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $priority = htmlspecialchars($entry['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $lines[] = '    <url>';
            $lines[] = "        <loc>{$loc}</loc>";
            $lines[] = "        <lastmod>{$lastmod}</lastmod>";
            $lines[] = "        <changefreq>{$changefreq}</changefreq>";
            $lines[] = "        <priority>{$priority}</priority>";
            $lines[] = '    </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }
}
