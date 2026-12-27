<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Photo;
use App\Models\User;
use App\Services\InstagramEmbedService;
use App\Services\SiteSettingService;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Task09SeoSecurityPhase2Test extends TestCase
{
    use RefreshDatabase;

    public function test_dynamic_seo_and_open_graph_meta_tags_render_on_home_gallery_and_album_detail(): void
    {
        $this->seed(SiteSettingSeeder::class);

        app(SiteSettingService::class)->setMany([
            'site_name' => 'Portal Humas LPP Semarang',
            'seo_meta_title' => 'Beranda Resmi — Portal Humas LPP Semarang',
            'seo_meta_description' => 'Dokumentasi kegiatan pembinaan dan karya kreatif warga binaan.',
            'seo_og_image_path' => 'settings/seo/og-utama.webp',
        ]);

        $category = Category::factory()->create([
            'name' => 'Pembinaan',
            'slug' => 'pembinaan',
            'description' => 'Dokumentasi pembinaan kemandirian dan kepribadian warga binaan.',
        ]);

        $longHtmlDescription = '<p><strong>Pelatihan Membatik Nusantara</strong> diikuti puluhan warga binaan dengan bimbingan instruktur profesional untuk mengasah keterampilan wirausaha mandiri serta menghasilkan kain batik tulis bermutu tinggi bagi masyarakat Semarang.</p>';

        $album = Album::factory()->for($category)->published()->create([
            'title' => 'Pelatihan Membatik Nusantara 2026',
            'slug' => 'pelatihan-membatik-nusantara-2026',
            'event_date' => '2026-12-10',
            'description' => $longHtmlDescription,
            'cover_photo_path' => 'albums/thumb/batik-nusantara.webp',
        ]);
        Photo::factory()->for($album)->create();

        // 1. Beranda (/)
        $expectedHomeOg = Storage::disk((string) config('media.disk', 'public'))->url('settings/seo/og-utama.webp');
        $expectedHomeOg = str_starts_with($expectedHomeOg, 'http') ? $expectedHomeOg : url($expectedHomeOg);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('<title>Beranda Resmi — Portal Humas LPP Semarang</title>', false);
        $home->assertSee('name="description" content="Dokumentasi kegiatan pembinaan dan karya kreatif warga binaan."', false);
        $home->assertSee('<link rel="canonical" href="'.route('home').'">', false);
        $home->assertSee('property="og:type" content="website"', false);
        $home->assertSee('property="og:title" content="Beranda Resmi — Portal Humas LPP Semarang"', false);
        $home->assertSee('property="og:description" content="Dokumentasi kegiatan pembinaan dan karya kreatif warga binaan."', false);
        $home->assertSee('property="og:image" content="'.$expectedHomeOg.'"', false);
        $home->assertSee('name="twitter:card" content="summary_large_image"', false);

        // 2. Arsip Galeri (/galeri & filter kategori)
        $archiveFiltered = $this->get('/galeri?kategori=pembinaan');
        $archiveFiltered->assertOk();
        $archiveFiltered->assertSee('<title>Galeri Pembinaan | Portal Humas LPP Semarang</title>', false);
        $archiveFiltered->assertSee('property="og:title" content="Galeri Pembinaan | Portal Humas LPP Semarang"', false);
        $archiveFiltered->assertSee('property="og:description" content="Dokumentasi pembinaan kemandirian dan kepribadian warga binaan."', false);
        $archiveFiltered->assertSee('name="twitter:card" content="summary_large_image"', false);

        // 3. Detail Album (/galeri/{slug})
        $expectedAlbumOg = Storage::disk((string) config('media.disk', 'public'))->url('albums/thumb/batik-nusantara.webp');
        $expectedAlbumOg = str_starts_with($expectedAlbumOg, 'http') ? $expectedAlbumOg : url($expectedAlbumOg);

        $detail = $this->get(route('gallery.show', ['slug' => $album->slug]));
        $detail->assertOk();
        $detail->assertSee('property="og:type" content="article"', false);
        $detail->assertSee('property="og:title" content="Pelatihan Membatik Nusantara 2026 | Portal Humas LPP Semarang"', false);
        $detail->assertSee('property="og:image" content="'.$expectedAlbumOg.'"', false);
        $detail->assertSee('name="twitter:card" content="summary_large_image"', false);
        $detail->assertSee('property="article:published_time"', false);

        $html = (string) $detail->getContent();
        $this->assertTrue(
            preg_match('/<meta\s+property="og:description"\s+content="([^"]+)"/i', $html, $descMatch) === 1,
            'Meta og:description tidak ditemukan pada halaman detail album.'
        );
        $decodedDesc = html_entity_decode($descMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringNotContainsString('<strong>', $decodedDesc);
        $this->assertStringNotContainsString('<p>', $decodedDesc);
        $this->assertLessThanOrEqual(155, mb_strlen($decodedDesc));
    }

    public function test_sitemap_xml_lists_only_published_urls_invalidates_on_mutation_and_robots_disallows_admin(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create();

        $publishedAlbum = Album::factory()->for($category)->published()->create([
            'slug' => 'album-publik-sitemap',
        ]);

        Album::factory()->for($category)->draft()->create([
            'slug' => 'album-draft-rahasia',
        ]);

        Album::factory()->for($category)->create([
            'slug' => 'album-belum-izin-sitemap',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $xmlString = (string) $response->getContent();
        $xml = simplexml_load_string($xmlString);
        $this->assertNotFalse($xml, 'Output /sitemap.xml harus merupakan dokumen XML valid.');

        $locs = [];
        foreach ($xml->url as $urlNode) {
            $locs[] = (string) $urlNode->loc;
        }

        $this->assertContains(route('home'), $locs);
        $this->assertContains(route('gallery.index'), $locs);
        $this->assertContains(route('instagram.index'), $locs);
        $this->assertContains(route('video.index'), $locs);
        $this->assertContains(route('about.index'), $locs);
        $this->assertContains(route('gallery.show', ['slug' => $publishedAlbum->slug]), $locs);
        $this->assertNotContains(route('gallery.show', ['slug' => 'album-draft-rahasia']), $locs);
        $this->assertNotContains(route('gallery.show', ['slug' => 'album-belum-izin-sitemap']), $locs);

        // Tambah album publik baru -> cache sitemap wajib otomatis ter-invalidate.
        $newAlbum = Album::factory()->for($category)->published()->create([
            'slug' => 'album-baru-terpublikasi',
        ]);

        $updatedResponse = $this->get('/sitemap.xml');
        $updatedResponse->assertOk();
        $updatedResponse->assertSee(route('gallery.show', ['slug' => $newAlbum->slug]), false);

        // Verifikasi robots.txt mengizinkan publik dan melarang /admin & /go/.
        $robots = (string) file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Allow: /', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /go/', $robots);
    }

    public function test_editorial_404_and_standalone_500_error_pages_render_cleanly(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $notFound = $this->get('/halaman-yang-tidak-tersedia-404');
        $notFound->assertNotFound();
        $notFound->assertSee('Halaman tidak ditemukan');
        $notFound->assertSee('name="robots" content="noindex, nofollow"', false);
        $notFound->assertSee('Kembali ke Beranda');
        $notFound->assertSee('Jelajahi Arsip Galeri');

        // Halaman 500 wajib standalone (0 query SQL dan bebas inline JS).
        DB::flushQueryLog();
        DB::enableQueryLog();
        $html500 = view('errors.500')->render();
        $queries500 = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(0, $queries500, 'Halaman errors.500 tidak boleh mengeksekusi query database.');
        $this->assertStringContainsString('Terjadi gangguan sementara pada server', $html500);
        $this->assertStringContainsString('name="robots" content="noindex, nofollow"', $html500);
        $this->assertStringNotContainsString('<script', $html500);
    }

    public function test_landing_page_renders_instagram_preview_modal_without_initial_iframes_and_wires_tracking_urls(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $highlight = InstagramHighlight::factory()->published()->create([
            'post_url' => 'https://www.instagram.com/reel/LPP_REEL_09/',
            'post_type' => InstagramPostType::Reels,
            'caption' => "Baris pertama caption penuh.\nBaris kedua informasi acara pembinaan.",
            'thumbnail_path' => 'instagram/reel-09.webp',
            'posted_at' => '2026-12-12',
        ]);

        $response = $this->get('/');
        $response->assertOk();

        // Modal pratinjau + fallback tautan langsung ke Instagram tersedia, 0 <iframe> di HTML awal.
        $response->assertDontSee('<iframe', false);
        $response->assertSee('editorialInstagramShowcase', false);
        $response->assertSee('blockquote', false);
        $response->assertSee('instagram-media', false);
        $response->assertSee('Buka Langsung di Instagram');
        $response->assertSee('Pratinjau');
        $response->assertSee('Instagram');
        $response->assertSee('Tampilan Instagram');
        $response->assertSee(route('go.instagram.highlight', ['highlight' => $highlight->id]), false);
        $response->assertSee(route('go.instagram.profile'), false);

        $html = (string) $response->getContent();
        $this->assertTrue(
            preg_match("/editorialInstagramShowcase\(JSON\.parse\('([^']+)'\)\)/", $html, $igMatch) === 1,
            'Payload JSON editorialInstagramShowcase tidak ditemukan pada HTML.'
        );
        /** @var string $jsonString */
        $jsonString = json_decode('"'.$igMatch[1].'"', true, 512, JSON_THROW_ON_ERROR);
        /** @var array<string, mixed> $decodedConfig */
        $decodedConfig = json_decode($jsonString, true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $decodedConfig['highlights']);
        $this->assertSame(
            'https://www.instagram.com/reel/LPP_REEL_09/embed/captioned/',
            $decodedConfig['highlights'][0]['embed_iframe_url']
        );
        $this->assertSame(
            route('go.instagram.highlight', ['highlight' => $highlight->id]),
            $decodedConfig['highlights'][0]['track_url']
        );
    }

    public function test_album_views_count_increments_once_per_session_and_ignores_scrapers(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create();
        $album = Album::factory()->for($category)->published()->create([
            'slug' => 'album-uji-kunjungan',
            'views_count' => 0,
        ]);
        $originalUpdatedAt = $album->updated_at?->toDateTimeString();

        // 1. Kunjungan pertama -> bertambah 1.
        $this->get(route('gallery.show', ['slug' => $album->slug]))->assertOk();
        $album->refresh();
        $this->assertSame(1, $album->views_count);
        $this->assertSame($originalUpdatedAt, $album->updated_at?->toDateTimeString());

        // 2. Refresh berulang pada session sama -> terdeduplikasi (tetap 1).
        $this->get(route('gallery.show', ['slug' => $album->slug]))->assertOk();
        $this->get(route('gallery.show', ['slug' => $album->slug]))->assertOk();
        $this->assertSame(1, $album->fresh()->views_count);

        // 3. Pengunjung baru (session dibersihkan) -> bertambah menjadi 2.
        $this->flushSession();
        $this->get(route('gallery.show', ['slug' => $album->slug]))->assertOk();
        $this->assertSame(2, $album->fresh()->views_count);

        // 4. Scraper WhatsApp preview -> tidak menggembungkan views_count.
        $this->flushSession();
        $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0')
            ->get(route('gallery.show', ['slug' => $album->slug]))
            ->assertOk();
        $this->assertSame(2, $album->fresh()->views_count);
    }

    public function test_instagram_tracking_redirects_count_clicks_safely_and_prevent_open_redirect(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $publishedHighlight = InstagramHighlight::factory()->published()->create([
            'post_url' => 'https://www.instagram.com/p/LPP_SAFE_123/',
            'clicks_count' => 0,
        ]);

        $draftHighlight = InstagramHighlight::factory()->draft()->create([
            'post_url' => 'https://www.instagram.com/p/LPP_DRAFT_456/',
            'clicks_count' => 0,
        ]);

        $unclearedHighlight = InstagramHighlight::factory()->create([
            'post_url' => 'https://www.instagram.com/p/LPP_UNCLEARED_789/',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
            'clicks_count' => 0,
        ]);

        // Simulasikan data korup / berbahaya langsung di DB untuk menguji defense-in-depth anti open-redirect.
        $evilHighlight = InstagramHighlight::factory()->published()->create([
            'post_url' => 'https://evil.example.com/phishing',
            'clicks_count' => 0,
        ]);

        // 1. Highlight publik valid -> redirect 302 + increment clicks_count.
        $resp1 = $this->get(route('go.instagram.highlight', ['highlight' => $publishedHighlight->id]));
        $resp1->assertStatus(302);
        $resp1->assertRedirect('https://www.instagram.com/p/LPP_SAFE_123/');
        $this->assertStringContainsString('no-store', (string) $resp1->headers->get('Cache-Control'));
        $this->assertSame(1, $publishedHighlight->fresh()->clicks_count);

        // Deduplikasi ringan dalam session sama -> tidak langsung ganda.
        $this->get(route('go.instagram.highlight', ['highlight' => $publishedHighlight->id]))
            ->assertStatus(302);
        $this->assertSame(1, $publishedHighlight->fresh()->clicks_count);

        // Session baru -> bertambah menjadi 2.
        $this->flushSession();
        $this->get(route('go.instagram.highlight', ['highlight' => $publishedHighlight->id]))
            ->assertStatus(302);
        $this->assertSame(2, $publishedHighlight->fresh()->clicks_count);

        // 2. Draft, belum izin, tidak ada, dan URL non-Instagram wajib ditolak 404 tanpa increment.
        $this->get(route('go.instagram.highlight', ['highlight' => $draftHighlight->id]))->assertNotFound();
        $this->get(route('go.instagram.highlight', ['highlight' => $unclearedHighlight->id]))->assertNotFound();
        $this->get(route('go.instagram.highlight', ['highlight' => $evilHighlight->id]))->assertNotFound();
        $this->get('/go/instagram/999999')->assertNotFound();
        $this->assertSame(0, $evilHighlight->fresh()->clicks_count);

        // 3. Profile redirect -> redirect 302 + increment instagram_profile_clicks.
        $profileResp = $this->get(route('go.instagram.profile'));
        $profileResp->assertStatus(302);
        $profileResp->assertRedirect('https://www.instagram.com/lapasperempuansemarang/');
        $this->assertSame('1', (string) app(SiteSettingService::class)->get('instagram_profile_clicks'));

        // Deduplikasi session sama -> tetap 1.
        $this->get(route('go.instagram.profile'))->assertStatus(302);
        $this->assertSame('1', (string) app(SiteSettingService::class)->get('instagram_profile_clicks'));

        // Jika nilai instagram_url di DB korup ke domain asing -> fallback aman ke profil resmi (anti open-redirect).
        app(SiteSettingService::class)->setMany([
            'instagram_url' => 'https://attacker.invalid/steal',
        ]);
        $this->flushSession();
        $safeFallback = $this->get(route('go.instagram.profile'));
        $safeFallback->assertStatus(302);
        $safeFallback->assertRedirect(InstagramEmbedService::DEFAULT_PROFILE_URL);
        $this->assertSame('2', (string) app(SiteSettingService::class)->get('instagram_profile_clicks'));
    }

    public function test_security_headers_and_nonce_csp_are_applied_across_web_responses(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $response = $this->get('/');
        $response->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
        // Pada HTTP non-secure (testing/lokal XAMPP), HSTS tidak boleh dipaksa.
        $this->assertFalse($response->headers->has('Strict-Transport-Security'));

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertNotSame('', $csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("worker-src 'self' blob:", $csp);
        $this->assertStringContainsString('https://www.youtube-nocookie.com', $csp);
        $this->assertStringContainsString('https://player.vimeo.com', $csp);
        $this->assertStringContainsString('https://www.instagram.com', $csp);
        $this->assertStringContainsString('blob:', $csp);

        // Pastikan script-src memakai nonce unik tanpa 'unsafe-inline', dan nonce cocok di tag <script>.
        $this->assertTrue(
            preg_match("/script-src\s+([^;]+)/i", $csp, $scriptSrcMatch) === 1,
            'Direktif script-src wajib ada pada CSP.'
        );
        $scriptSrc = $scriptSrcMatch[1];
        $this->assertStringNotContainsString("'unsafe-inline'", $scriptSrc);
        $this->assertStringContainsString("'unsafe-eval'", $scriptSrc);
        $this->assertStringContainsString('https://www.instagram.com', $scriptSrc);
        $this->assertTrue(
            preg_match("/'nonce-([A-Za-z0-9_-]+)'/", $scriptSrc, $nonceMatch) === 1,
            'Direktif script-src wajib membawa nonce kriptografis.'
        );
        $nonce = $nonceMatch[1];
        $response->assertSee('<script nonce="'.$nonce.'">', false);

        // Pada koneksi HTTPS, HSTS aktif.
        $httpsResponse = $this->get('https://localhost/');
        $httpsResponse->assertOk();
        $this->assertStringContainsString('max-age=31536000', (string) $httpsResponse->headers->get('Strict-Transport-Security'));
    }

    public function test_enabling_watermark_in_admin_settings_applies_watermark_to_newly_uploaded_album_photos(): void
    {
        Storage::fake('public');
        $this->seed(SiteSettingSeeder::class);

        $admin = User::factory()->create();
        $category = Category::factory()->create();
        $album = Album::factory()->for($category)->published()->create();

        // Buat sumber JPEG gelap solid identik untuk perbandingan watermark OFF vs ON.
        $canvas = imagecreatetruecolor(800, 600);
        $navy = imagecolorallocate($canvas, 15, 36, 62);
        imagefilledrectangle($canvas, 0, 0, 800, 600, $navy);
        ob_start();
        imagejpeg($canvas, null, 90);
        $jpegBinary = (string) ob_get_clean();
        imagedestroy($canvas);

        $tmpClean = tempnam(sys_get_temp_dir(), 'lpp_wm_off_').'.jpg';
        $tmpWm = tempnam(sys_get_temp_dir(), 'lpp_wm_on_').'.jpg';
        file_put_contents($tmpClean, $jpegBinary);
        file_put_contents($tmpWm, $jpegBinary);

        try {
            // 1. Upload saat watermark nonaktif.
            app(SiteSettingService::class)->setMany([
                'watermark_enabled' => '0',
                'watermark_text' => 'Dokumentasi © Lapas Perempuan Semarang',
            ]);

            $this->actingAs($admin)
                ->postJson(route('admin.albums.photos.store', $album), [
                    'photos' => [new UploadedFile($tmpClean, 'clean.jpg', 'image/jpeg', null, true)],
                ])
                ->assertCreated();

            /** @var Photo $cleanPhoto */
            $cleanPhoto = $album->photos()->reorder('id', 'asc')->firstOrFail();

            // 2. Aktifkan watermark melalui site_settings lalu upload foto baru.
            app(SiteSettingService::class)->setMany([
                'watermark_enabled' => '1',
                'watermark_text' => 'Dokumentasi © Lapas Perempuan Semarang',
            ]);

            $this->actingAs($admin)
                ->postJson(route('admin.albums.photos.store', $album), [
                    'photos' => [new UploadedFile($tmpWm, 'watermarked.jpg', 'image/jpeg', null, true)],
                ])
                ->assertCreated();

            /** @var Photo $wmPhoto */
            $wmPhoto = $album->photos()->reorder('id', 'desc')->firstOrFail();
            $this->assertNotSame($cleanPhoto->id, $wmPhoto->id);

            $cleanLarge = Storage::disk('public')->get($cleanPhoto->large_path);
            $wmLarge = Storage::disk('public')->get($wmPhoto->large_path);
            $cleanThumb = Storage::disk('public')->get($cleanPhoto->thumb_path);
            $wmThumb = Storage::disk('public')->get($wmPhoto->thumb_path);

            $this->assertNotSame($cleanLarge, $wmLarge, 'Foto large baru wajib mengandung watermark setelah diaktifkan di pengaturan.');
            $this->assertSame($cleanThumb, $wmThumb, 'Thumbnail grid wajib tetap bersih tanpa watermark.');
        } finally {
            @unlink($tmpClean);
            @unlink($tmpWm);
        }
    }
}
