<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Photo;
use App\Models\Video;
use App\Services\AlbumPhotoService;
use App\Services\PublicLandingService;
use App\Services\SiteSettingService;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicLandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_all_eight_sections_dynamically_without_initial_iframes_or_admin_charts(): void
    {
        $this->seed(SiteSettingSeeder::class);

        app(SiteSettingService::class)->setMany([
            'site_name' => 'Arsip Visual LPP Semarang',
            'site_tagline' => 'Dokumentasi Resmi Kegiatan Pembinaan',
            'hero_title' => 'Arsip Visual Kegiatan Lapas Perempuan Semarang 2026',
            'hero_subtitle' => 'Rangkuman foto kegiatan pembinaan, unggahan Instagram terkurasi, dan karya video dokumenter.',
            'hero_cta_primary_label' => 'Jelajahi Album Foto',
            'hero_cta_secondary_label' => 'Putar Karya Video',
            'hero_image_path' => 'settings/hero/utama.webp',
            'hero_collage_image_2_path' => 'settings/hero/kolase-2.webp',
            'hero_collage_image_3_path' => 'settings/hero/kolase-3.webp',
            'gallery_section_title' => 'Galeri Kegiatan Terkurasi',
            'gallery_section_subtitle' => 'Dokumentasi acara berdasarkan kategori resmi.',
            'instagram_handle' => '@lapasperempuansemarang',
            'instagram_url' => 'https://www.instagram.com/lapasperempuansemarang/',
            'instagram_section_title' => 'Sorotan Kanal Instagram',
            'instagram_section_description' => 'Unggahan pilihan dari akun resmi instansi.',
            'video_section_title' => 'Etalase Karya Audio Visual',
            'video_section_subtitle' => 'Dokumenter, profil, dan aftermovie kegiatan.',
            'about_title' => 'Tentang Etalase Dokumentasi Publik',
            'about_description' => "Paragraf pertama tentang tujuan portal.\n\nParagraf kedua mengenai transparansi visual.",
            'about_credit' => 'Disusun oleh Tim Humas & Dokumentasi LPP Semarang',
            'about_publication_notice' => 'Seluruh foto dan video telah diverifikasi izin publikasinya sesuai etika pemasyarakatan.',
            'about_image_path' => 'settings/about/ruang-karya.webp',
            'seo_meta_title' => 'Beranda — Arsip Visual LPP Semarang',
            'seo_meta_description' => 'Portal arsip visual kegiatan pembinaan Lapas Perempuan Semarang.',
        ]);

        $catPembinaan = Category::factory()->create([
            'name' => 'Pembinaan',
            'slug' => 'pembinaan',
            'sort_order' => 1,
        ]);

        $catKunjungan = Category::factory()->create([
            'name' => 'Kunjungan',
            'slug' => 'kunjungan',
            'sort_order' => 2,
        ]);

        $album1 = Album::factory()->published()->create([
            'category_id' => $catPembinaan->id,
            'title' => 'Pelatihan Batik Pesisir Warga Binaan',
            'slug' => 'pelatihan-batik-pesisir',
            'event_date' => '2026-12-17',
            'cover_photo_path' => 'albums/thumb/batik-cover.webp',
        ]);
        Photo::factory()->count(4)->create(['album_id' => $album1->id]);

        $album2 = Album::factory()->published()->create([
            'category_id' => $catKunjungan->id,
            'title' => 'Monitoring Layanan Publik Kanwil Jateng',
            'slug' => 'monitoring-layanan-kanwil',
            'event_date' => '2026-11-10',
            'cover_photo_path' => 'albums/thumb/kanwil-cover.webp',
        ]);
        Photo::factory()->count(2)->create(['album_id' => $album2->id]);

        // 9 highlight publik -> ringkasan Beranda menampilkan maksimal 6 sorotan terbaru.
        for ($i = 1; $i <= 9; $i++) {
            InstagramHighlight::factory()->published()->create([
                'post_url' => "https://www.instagram.com/p/LPP_PUB_{$i}/",
                'post_type' => $i % 3 === 0 ? InstagramPostType::Reels : ($i % 2 === 0 ? InstagramPostType::Carousel : InstagramPostType::Post),
                'caption' => "Caption sorotan publik ke-{$i} kegiatan pembinaan.",
                'thumbnail_path' => "instagram/ig-{$i}.webp",
                'posted_at' => '2026-12-01',
                'sort_order' => $i,
            ]);
        }

        $featuredVideo = Video::factory()->published()->featured()->create([
            'title' => 'Profil Pembinaan Kemandirian 2026',
            'slug' => 'profil-pembinaan-2026',
            'category_label' => 'Profil',
            'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'thumbnail_path' => 'videos/featured-profil.webp',
            'video_date' => '2026-12-15',
            'synopsis' => 'Sinopsis lengkap video profil resmi pembinaan.',
            'sort_order' => 3,
        ]);

        $otherVideo1 = Video::factory()->published()->create([
            'title' => 'Mini Dokumenter Batik Tulis',
            'slug' => 'dokumenter-batik-tulis',
            'category_label' => 'Dokumenter',
            'embed_url' => 'https://vimeo.com/76979871',
            'thumbnail_path' => 'videos/dokumenter-batik.webp',
            'video_date' => '2026-12-14',
            'synopsis' => 'Kisah di balik karya batik warga binaan.',
            'sort_order' => 2,
        ]);

        $otherVideo2 = Video::factory()->published()->create([
            'title' => 'Aftermovie Hari Bakti Pemasyarakatan',
            'slug' => 'aftermovie-hbp-2026',
            'category_label' => 'Aftermovie',
            'embed_url' => 'https://youtu.be/ysz5S6PUM-U',
            'thumbnail_path' => 'videos/aftermovie-hbp.webp',
            'video_date' => '2026-12-10',
            'synopsis' => 'Rangkuman momen upacara dan bakti sosial.',
            'sort_order' => 1,
        ]);

        $response = $this->get('/');

        $response->assertOk();

        // Section 1 (Nav) & Section 8 (Footer) + SEO/OG
        $response->assertSee('Arsip Visual LPP Semarang', false);
        $response->assertSee('Beranda — Arsip Visual LPP Semarang', false);
        $response->assertSee('id="beranda"', false);
        $response->assertSee('id="foto-acara"', false);
        $response->assertSee('id="instagram"', false);
        $response->assertSee('id="video"', false);
        $response->assertSee('id="tentang"', false);

        // Section 2 (Hero 3-photo collage + LCP attributes + CTA menuju /galeri & /video)
        $response->assertSee('Arsip Visual Kegiatan Lapas Perempuan Semarang 2026');
        $response->assertSee('Jelajahi Album Foto');
        $response->assertSee('Putar Karya Video');
        $response->assertSee('href="'.route('gallery.index').'"', false);
        $response->assertSee('href="'.route('video.index').'"', false);
        $response->assertSee('fetchpriority="high"', false);
        $heroUrl = Storage::disk((string) config('media.disk', 'public'))->url('settings/hero/utama.webp');
        $response->assertSee($heroUrl, false);

        // Section 3 (Pita Statistik otomatis: 2 album, 6 foto, 3 video dengan label default Dokumentasi, Berita, Video)
        $response->assertSee('Dokumentasi');
        $response->assertSee('Berita');
        $response->assertSee('Video');

        // Section 4 (Album & kategori + format tanggal Indonesia + CTA /galeri)
        $response->assertSee('Galeri Kegiatan Terkurasi');
        $response->assertSee('Pelatihan Batik Pesisir Warga Binaan');
        $response->assertSee('17 Desember 2026');
        $response->assertSee('4 foto');
        $response->assertSee('Monitoring Layanan Publik Kanwil Jateng');
        $response->assertSee('/galeri/pelatihan-batik-pesisir', false);
        $response->assertSee('Lihat Semua Dokumentasi');

        // Section 5 (Ringkasan Highlight IG maks. 6 item + CTA /instagram)
        $response->assertSee('Sorotan Kanal Instagram');
        $response->assertSee('Caption sorotan publik ke-1 kegiatan pembinaan.');
        $response->assertSee('Caption sorotan publik ke-6 kegiatan pembinaan.');
        $response->assertDontSee('Caption sorotan publik ke-7 kegiatan pembinaan.');
        $response->assertDontSee('Caption sorotan publik ke-9 kegiatan pembinaan.');
        $response->assertSee('Lihat di Instagram');
        $response->assertSee('Lihat Semua Berita');
        $response->assertSee('href="'.route('instagram.index').'"', false);

        // Section 6 (Etalase 3 Video Portrait 9:16 + ZERO <iframe> di HTML awal + CTA /video)
        $response->assertSee('Etalase Karya Audio Visual');
        $response->assertSee('Video Unggulan');
        $response->assertSee($featuredVideo->title);
        $response->assertSee('Sinopsis lengkap video profil resmi pembinaan.');
        $response->assertSee($otherVideo1->title);
        $response->assertSee($otherVideo2->title);
        $response->assertSee('Putar Video');
        $response->assertSee('Lihat Semua Video');
        $response->assertDontSee('<iframe', false);

        // Section 7 (Ringkasan Tentang & Catatan Etika Publikasi + CTA /tentang)
        $response->assertSee('Tentang Etalase Dokumentasi Publik');
        $response->assertSee('Paragraf pertama tentang tujuan portal.');
        $response->assertSee('Paragraf kedua mengenai transparansi visual.');
        $response->assertSee('Disusun oleh Tim Humas &amp; Dokumentasi LPP Semarang', false);
        $response->assertSee('Seluruh foto dan video telah diverifikasi izin publikasinya sesuai etika pemasyarakatan.');
        $response->assertSee('Selengkapnya Tentang Portal &amp; Etika Publikasi', false);
        $response->assertSee('href="'.route('about.index').'"', false);

        // Bundle publik wajib bersih dari Chart.js / skrip admin
        $response->assertDontSee('admin-charts', false);
        $response->assertDontSee('admin-album-photos', false);
        $response->assertDontSee('admin-media-forms', false);
    }

    public function test_draft_and_uncleared_content_never_leaks_to_landing_page_or_filter_endpoint(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create([
            'name' => 'Pembinaan',
            'slug' => 'pembinaan',
            'sort_order' => 1,
        ]);

        $publicAlbum = Album::factory()->published()->create([
            'category_id' => $category->id,
            'title' => 'Album Publik Lolos Verifikasi',
            'slug' => 'album-publik-lolos',
        ]);
        Photo::factory()->count(2)->create(['album_id' => $publicAlbum->id]);

        $draftAlbum = Album::factory()->draft()->create([
            'category_id' => $category->id,
            'title' => 'Album Rahasia Draft Internal',
            'slug' => 'album-rahasia-draft',
        ]);
        Photo::factory()->count(5)->create(['album_id' => $draftAlbum->id]);

        $unclearedAlbum = Album::factory()->create([
            'category_id' => $category->id,
            'title' => 'Album Publik Belum Izin Tayang',
            'slug' => 'album-belum-izin',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);
        Photo::factory()->count(7)->create(['album_id' => $unclearedAlbum->id]);

        InstagramHighlight::factory()->published()->create([
            'caption' => 'Highlight IG Publik Sah',
            'sort_order' => 1,
        ]);
        InstagramHighlight::factory()->draft()->create([
            'caption' => 'Highlight IG Draft Tersembunyi',
            'sort_order' => 2,
        ]);
        InstagramHighlight::factory()->create([
            'caption' => 'Highlight IG Belum Izin Publik',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
            'sort_order' => 3,
        ]);

        Video::factory()->published()->create([
            'title' => 'Video Publik Sah',
            'is_featured' => false,
            'sort_order' => 2,
        ]);
        Video::factory()->draft()->featured()->create([
            'title' => 'Video Draft Unggulan Terlarang',
            'sort_order' => 1,
        ]);
        Video::factory()->featured()->create([
            'title' => 'Video Belum Izin Tayang Terlarang',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
            'sort_order' => 1,
        ]);

        $response = $this->get('/');
        $response->assertOk();

        // Konten publik tampil
        $response->assertSee('Album Publik Lolos Verifikasi');
        $response->assertSee('Highlight IG Publik Sah');
        $response->assertSee('Video Publik Sah');

        // Konten draft & belum izin tayang TIDAK BOLEH muncul
        $response->assertDontSee('Album Rahasia Draft Internal');
        $response->assertDontSee('Album Publik Belum Izin Tayang');
        $response->assertDontSee('Highlight IG Draft Tersembunyi');
        $response->assertDontSee('Highlight IG Belum Izin Publik');
        $response->assertDontSee('Video Draft Unggulan Terlarang');
        $response->assertDontSee('Video Belum Izin Tayang Terlarang');

        // Verifikasi juga statistik otomatis hanya menghitung konten publik (1 album, 1 berita IG, 1 video)
        $stats = app(PublicLandingService::class)->getPublishedStats();
        $this->assertSame('auto', $stats['mode']);
        $this->assertSame(1, $stats['items'][0]['value']);
        $this->assertSame(1, $stats['items'][1]['value']);
        $this->assertSame(1, $stats['items'][2]['value']);

        // Endpoint JSON filter kategori juga tidak boleh membocorkan draft/uncleared
        $jsonResponse = $this->getJson('/beranda/albums?kategori=pembinaan');
        $jsonResponse->assertOk()
            ->assertJsonPath('total_in_category', 1)
            ->assertJsonCount(1, 'albums')
            ->assertJsonPath('albums.0.title', 'Album Publik Lolos Verifikasi');
    }

    public function test_stats_ribbon_uses_auto_cms_counts_and_invalidates_cache_on_mutations(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create();
        $album = Album::factory()->published()->create(['category_id' => $category->id]);
        Photo::factory()->count(3)->create(['album_id' => $album->id]);
        $highlightA = InstagramHighlight::factory()->published()->create();
        $highlightB = InstagramHighlight::factory()->published()->create();
        $video = Video::factory()->published()->create();

        // Warm cache pada mode auto (1 album, 2 berita IG, 1 video)
        $service = app(PublicLandingService::class);
        $initialStats = $service->getPublishedStats();
        $this->assertSame(1, $initialStats['items'][0]['value']);
        $this->assertSame(2, $initialStats['items'][1]['value']);
        $this->assertSame(1, $initialStats['items'][2]['value']);

        // Tambah foto di dalam album tidak boleh menggelembungkan angka Berita
        Photo::factory()->count(10)->create(['album_id' => $album->id]);
        $afterPhotosStats = $service->getPublishedStats();
        $this->assertSame(2, $afterPhotosStats['items'][1]['value']);

        // Tambah album, berita IG, & video publik -> cache wajib langsung ter-invalidate via model event
        Album::factory()->published()->create(['category_id' => $category->id]);
        $highlightC = InstagramHighlight::factory()->published()->create();
        Video::factory()->published()->create();

        $afterCreateStats = $service->getPublishedStats();
        $this->assertSame(2, $afterCreateStats['items'][0]['value']);
        $this->assertSame(3, $afterCreateStats['items'][1]['value']);
        $this->assertSame(2, $afterCreateStats['items'][2]['value']);

        // Ubah status berita IG menjadi draft atau belum izin publik -> angka Berita turun
        $highlightC->update(['status' => PublishStatus::Draft]);
        $this->assertSame(2, $service->getPublishedStats()['items'][1]['value']);

        $highlightB->update(['is_cleared_for_public' => false]);
        $this->assertSame(1, $service->getPublishedStats()['items'][1]['value']);

        // Hapus berita IG & video -> angka turun hingga 0 tanpa fallback palsu
        $highlightA->delete();
        $afterNewsDeleteStats = $service->getPublishedStats();
        $this->assertSame(0, $afterNewsDeleteStats['items'][1]['value']);
        $this->assertSame('0', $afterNewsDeleteStats['items'][1]['formatted']);

        $video->delete();
        $afterVideoDeleteStats = $service->getPublishedStats();
        $this->assertSame(1, $afterVideoDeleteStats['items'][2]['value']);

        // Meskipun stats_mode=manual tersimpan di site_settings, pita statistik publik tetap memakai hitung otomatis CMS
        app(SiteSettingService::class)->setMany([
            'stats_mode' => 'manual',
            'stats_albums_manual' => '48',
            'stats_photos_manual' => '1250',
            'stats_videos_manual' => '19',
        ]);

        $autoEnforcedStats = $service->getPublishedStats();
        $this->assertSame('auto', $autoEnforcedStats['mode']);
        $this->assertSame(2, $autoEnforcedStats['items'][0]['value']);
        $this->assertSame(0, $autoEnforcedStats['items'][1]['value']);
        $this->assertSame(1, $autoEnforcedStats['items'][2]['value']);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Dokumentasi');
        $response->assertSee('Berita');
        $response->assertSee('Video');
        $response->assertDontSee('1.250');
    }

    public function test_featured_video_falls_back_to_latest_published_video_when_none_marked_featured(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $olderVideo = Video::factory()->published()->create([
            'title' => 'Video Dokumentasi Lama',
            'is_featured' => false,
            'video_date' => '2026-01-10',
            'sort_order' => 1,
        ]);

        $newestVideo = Video::factory()->published()->create([
            'title' => 'Video Dokumentasi Terbaru Fallback',
            'is_featured' => false,
            'video_date' => '2026-12-20',
            'sort_order' => 99,
        ]);

        $data = app(PublicLandingService::class)->getLandingData();

        $this->assertNotNull($data['video']['featured']);
        $this->assertSame($newestVideo->id, $data['video']['featured']->id);
        $this->assertCount(1, $data['video']['others']);
        $this->assertSame($olderVideo->id, $data['video']['others']->first()->id);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Video Dokumentasi Terbaru Fallback');
        $response->assertSee('Video Dokumentasi Lama');
    }

    public function test_hero_falls_back_to_published_album_covers_when_hero_images_not_uploaded(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create();
        Album::factory()->published()->create([
            'category_id' => $category->id,
            'title' => 'Album Sampul Hero Fallback',
            'cover_photo_path' => 'albums/thumb/fallback-hero-1.webp',
        ]);

        $data = app(PublicLandingService::class)->getLandingData();
        $this->assertCount(1, $data['hero']['images']);
        $this->assertSame('album_fallback', $data['hero']['images'][0]['source']);

        $response = $this->get('/');
        $response->assertOk();
        $expectedCover = Storage::disk((string) config('media.disk', 'public'))->url('albums/thumb/fallback-hero-1.webp');
        $response->assertSee($expectedCover, false);
        $response->assertSee('fetchpriority="high"', false);
    }

    public function test_category_filter_endpoint_filters_accurately_and_validates_query_parameter(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $catA = Category::factory()->create(['name' => 'Pembinaan', 'slug' => 'pembinaan', 'sort_order' => 1]);
        $catB = Category::factory()->create(['name' => 'Hari Besar', 'slug' => 'hari-besar', 'sort_order' => 2]);

        Album::factory()->published()->count(10)->create([
            'category_id' => $catA->id,
            'event_date' => '2026-12-10',
        ]);

        $olderCatB = Album::factory()->published()->create([
            'category_id' => $catB->id,
            'title' => 'Upacara Hari Kemerdekaan',
            'slug' => 'upacara-kemerdekaan',
            'event_date' => '2026-08-17',
        ]);

        // Meski album catB lebih lama dari top-9 global, endpoint filter kategori wajib menemukannya.
        $this->getJson('/beranda/albums?kategori=hari-besar')
            ->assertOk()
            ->assertJsonPath('active_category', 'hari-besar')
            ->assertJsonPath('category_name', 'Hari Besar')
            ->assertJsonPath('total_in_category', 1)
            ->assertJsonCount(1, 'albums')
            ->assertJsonPath('albums.0.slug', $olderCatB->slug);

        // Kategori dengan > 9 album dibatasi 9 item terbaru dengan total_in_category akurat
        $this->getJson('/beranda/albums?kategori=pembinaan')
            ->assertOk()
            ->assertJsonPath('total_in_category', 10)
            ->assertJsonCount(9, 'albums');

        // Kategori tak dikenal mengembalikan array kosong secara aman (tidak error)
        $this->getJson('/beranda/albums?kategori=tidak-ditemukan')
            ->assertOk()
            ->assertJsonPath('total_in_category', 0)
            ->assertJsonCount(0, 'albums');

        // Input slug tidak valid ditolak 422
        $this->getJson('/beranda/albums?kategori=invalid!!<script>')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['kategori']);
    }

    public function test_empty_states_render_cleanly_when_no_published_content_exists(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('id="beranda"', false);
        $response->assertSee('id="foto-acara"', false);
        $response->assertSee('id="instagram"', false);
        $response->assertSee('id="video"', false);
        $response->assertSee('id="tentang"', false);
        $response->assertSee('Belum ada album foto terpublikasi');
        $response->assertSee('Belum ada sorotan Instagram terpublikasi');
        $response->assertSee('Belum ada karya video terpublikasi');
    }

    public function test_landing_page_executes_bounded_queries_without_n_plus_one(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $categories = Category::factory()->count(4)->create();
        foreach ($categories as $category) {
            $albums = Album::factory()->published()->count(2)->create(['category_id' => $category->id]);
            foreach ($albums as $album) {
                Photo::factory()->count(3)->create(['album_id' => $album->id]);
            }
        }

        InstagramHighlight::factory()->published()->count(9)->create();
        Video::factory()->published()->featured()->create();
        Video::factory()->published()->count(5)->create();

        // Warm caches terlebih dahulu (site_settings & auto_stats)
        $this->get('/')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/')->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Warm request: categories (1) + albums (1) + eager category (1) + instagram (1) + videos (1) = 5 query konstan (0 N+1)
        $this->assertLessThanOrEqual(
            6,
            count($queries),
            'Terdeteksi query berlebih/N+1 pada GET /: '.count($queries).' query dijalankan.'
        );
    }
}
