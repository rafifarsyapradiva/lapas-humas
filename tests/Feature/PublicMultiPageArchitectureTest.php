<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Http\Controllers\Public\SitemapController;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Photo;
use App\Models\User;
use App\Models\Video;
use App\Services\AdminSiteSettingService;
use App\Services\SiteSettingService;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicMultiPageArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_dedicated_public_routes_return_ok_with_accurate_aria_current_and_no_admin_charts(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create(['name' => 'Pembinaan', 'slug' => 'pembinaan']);
        $album = Album::factory()->for($category)->published()->create(['slug' => 'kegiatan-membatik']);
        Photo::factory()->for($album)->count(2)->create();
        InstagramHighlight::factory()->published()->create();
        Video::factory()->published()->featured()->create();

        $pages = [
            ['url' => route('home'), 'activeHref' => route('home')],
            ['url' => route('gallery.index'), 'activeHref' => route('gallery.index')],
            ['url' => route('gallery.show', ['slug' => $album->slug]), 'activeHref' => route('gallery.index')],
            ['url' => route('instagram.index'), 'activeHref' => route('instagram.index')],
            ['url' => route('video.index'), 'activeHref' => route('video.index')],
            ['url' => route('about.index'), 'activeHref' => route('about.index')],
        ];

        foreach ($pages as $page) {
            $response = $this->get($page['url']);
            $response->assertOk();
            $response->assertDontSee('admin-charts', false);
            $response->assertDontSee('<iframe', false);

            $html = (string) $response->getContent();
            $escapedHref = preg_quote($page['activeHref'], '/');
            $this->assertMatchesRegularExpression(
                '/<a\s+[^>]*href="'.$escapedHref.'"[^>]*aria-current="page"/i',
                $html,
                "Link navigasi aktif untuk {$page['url']} wajib memiliki aria-current=\"page\"."
            );
        }
    }

    public function test_instagram_page_supports_type_filter_safe_search_sorting_pagination_modal_tracking_and_isolation(): void
    {
        $this->seed(SiteSettingSeeder::class);

        app(SiteSettingService::class)->setMany([
            'site_name' => 'Portal LPP Semarang',
            'instagram_handle' => '@lapasperempuansemarang',
            'instagram_section_title' => 'Sorotan Instagram Resmi',
            'instagram_section_description' => 'Arsip unggahan pilihan kegiatan pembinaan dan layanan publik.',
            'seo_og_image_path' => 'settings/seo/ig-og.webp',
        ]);

        // Buat 14 unggahan publik lintas tipe agar pagination (12/halaman) teruji.
        $publishedReels = InstagramHighlight::factory()->published()->create([
            'post_url' => 'https://www.instagram.com/reel/LPP_REEL_SPECIAL/',
            'post_type' => InstagramPostType::Reels,
            'caption' => 'Liputan khusus 100%_batik karya warga binaan.',
            'thumbnail_path' => 'instagram/reel-special.webp',
            'posted_at' => '2026-12-15',
            'sort_order' => 1,
        ]);

        $publishedCarousel = InstagramHighlight::factory()->published()->create([
            'post_url' => 'https://www.instagram.com/p/LPP_CAROUSEL_01/',
            'post_type' => InstagramPostType::Carousel,
            'caption' => 'Galeri slide kegiatan upacara Hari Bakti.',
            'thumbnail_path' => 'instagram/carousel-1.webp',
            'posted_at' => '2026-01-10',
            'sort_order' => 2,
        ]);

        for ($i = 1; $i <= 12; $i++) {
            InstagramHighlight::factory()->published()->create([
                'post_url' => "https://www.instagram.com/p/LPP_POST_{$i}/",
                'post_type' => InstagramPostType::Post,
                'caption' => "Dokumentasi harian pembinaan nomor {$i}.",
                'thumbnail_path' => "instagram/post-{$i}.webp",
                'posted_at' => sprintf('2026-06-%02d', $i),
                'sort_order' => $i + 2,
            ]);
        }

        // Draft & belum lolos izin publik TIDAK BOLEH pernah tampil.
        InstagramHighlight::factory()->draft()->create([
            'caption' => 'Draft Rahasia Instagram Internal',
        ]);
        InstagramHighlight::factory()->create([
            'caption' => 'Unggahan Publik Belum Izin Tayang',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);

        // 1. Halaman 1 default: 12 item, modal on-demand 0 iframe, SEO/OG, tracking URLs.
        $page1 = $this->get(route('instagram.index'));
        $page1->assertOk();
        $page1->assertSee('Sorotan Instagram Resmi');
        $page1->assertSee('Liputan khusus 100%_batik karya warga binaan.');
        $page1->assertSee('editorialInstagramShowcase', false);
        $page1->assertSee('Buka Langsung di Instagram');
        $page1->assertSee(route('go.instagram.highlight', ['highlight' => $publishedReels->id]), false);
        $page1->assertSee(route('go.instagram.profile'), false);
        $page1->assertDontSee('Draft Rahasia Instagram Internal');
        $page1->assertDontSee('Unggahan Publik Belum Izin Tayang');
        $page1->assertDontSee('<iframe', false);
        $page1->assertSee('<title>Sorotan Instagram Resmi | Portal LPP Semarang</title>', false);
        $page1->assertSee('<link rel="canonical" href="'.route('instagram.index').'">', false);
        $expectedOg = Storage::disk((string) config('media.disk', 'public'))->url('settings/seo/ig-og.webp');
        $expectedOg = str_starts_with($expectedOg, 'http') ? $expectedOg : url($expectedOg);
        $page1->assertSee('property="og:image" content="'.$expectedOg.'"', false);

        // 2. Pagination halaman 2 menampilkan 2 sisa item.
        $page2 = $this->get(route('instagram.index', ['page' => 2]));
        $page2->assertOk();
        $page2->assertSee('Dokumentasi harian pembinaan nomor 11.');
        $page2->assertSee('Dokumentasi harian pembinaan nomor 12.');

        // 3. Filter tipe ?tipe=reels hanya menampilkan Reels.
        $reelsFilter = $this->get(route('instagram.index', ['tipe' => 'reels']));
        $reelsFilter->assertOk();
        $reelsFilter->assertSee('Liputan khusus 100%_batik karya warga binaan.');
        $reelsFilter->assertDontSee('Galeri slide kegiatan upacara Hari Bakti.');

        // 4. Pencarian caption aman dengan wildcard literal % dan _ (ESCAPE '!').
        $searchWildcard = $this->get(route('instagram.index', ['q' => '100%_batik']));
        $searchWildcard->assertOk();
        $searchWildcard->assertSee('Liputan khusus 100%_batik karya warga binaan.');
        $searchWildcard->assertDontSee('Dokumentasi harian pembinaan nomor 1.');

        // 5. Urutan terlama menempatkan posted_at 2026-01-10 lebih awal.
        $oldest = $this->get(route('instagram.index', ['urut' => 'terlama']));
        $oldest->assertOk();
        $oldest->assertSeeInOrder([
            'Galeri slide kegiatan upacara Hari Bakti.',
            'Dokumentasi harian pembinaan nomor 1.',
        ]);

        // 6. Tipe tak dikenal tidak error & menampilkan empty state bersih.
        $unknownType = $this->get(route('instagram.index', ['tipe' => 'invalid-type']));
        $unknownType->assertOk();
        $unknownType->assertSee('Unggahan tidak ditemukan');

        // 7. Pastikan query halaman /instagram terikat & bebas N+1.
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('instagram.index'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(4, count($queries), 'Query /instagram melebihi batas bebas N+1.');
    }

    public function test_video_page_supports_featured_stage_category_filter_search_sorting_pagination_and_isolation(): void
    {
        $this->seed(SiteSettingSeeder::class);

        app(SiteSettingService::class)->setMany([
            'site_name' => 'Portal LPP Semarang',
            'video_section_title' => 'Galeri Video Karya Resmi',
            'video_section_subtitle' => 'Koleksi film dokumenter, profil pembinaan, dan liputan kegiatan.',
        ]);

        $featured = Video::factory()->published()->featured()->create([
            'title' => 'Profil Utama Pembinaan Kemandirian',
            'slug' => 'profil-utama-pembinaan',
            'category_label' => 'Profil',
            'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'video_date' => '2026-12-20',
            'synopsis' => 'Video profil unggulan mengenai pembinaan kemandirian.',
            'sort_order' => 99,
        ]);

        // Buat 10 video tambahan untuk menguji pagination (8/halaman) & urutan tanggal terbaru (mengabaikan sort_order).
        $docVideo = Video::factory()->published()->create([
            'title' => 'Dokumenter 100%_Karya Batik Tulis',
            'slug' => 'dokumenter-karya-batik',
            'category_label' => 'Dokumenter',
            'embed_url' => 'https://vimeo.com/76979871',
            'video_date' => now()->subDays(20)->format('Y-m-d'),
            'synopsis' => 'Kisah pengerjaan batik pesisir Semarang.',
            'sort_order' => 1,
            'created_at' => now()->subDays(20),
        ]);

        for ($i = 1; $i <= 9; $i++) {
            Video::factory()->published()->create([
                'title' => "Liputan Kegiatan Pembinaan Episode {$i}",
                'slug' => "liputan-kegiatan-{$i}",
                'category_label' => 'Liputan',
                'embed_url' => 'https://youtu.be/ysz5S6PUM-U',
                'video_date' => now()->subDays(15 - $i)->format('Y-m-d'),
                'synopsis' => "Ringkasan dokumentasi episode {$i}.",
                'sort_order' => 50 - $i,
                'created_at' => now()->subDays(15 - $i),
            ]);
        }

        // Video draft & belum izin tayang tidak boleh muncul.
        Video::factory()->draft()->create([
            'title' => 'Video Draft Internal Terlarang',
            'category_label' => 'Rahasia',
        ]);
        Video::factory()->create([
            'title' => 'Video Publik Belum Izin Tayang',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
            'category_label' => 'Tertahan',
        ]);

        // 1. Halaman 1 default: Video Unggulan tampil di panggung + 8 video terbaru berdasarkan video_date (terbaru dulu, bukan sort_order).
        $page1 = $this->get(route('video.index'));
        $page1->assertOk();
        $page1->assertSee('Galeri Video Karya Resmi');
        $page1->assertSee($featured->title);
        $page1->assertSee('Video Unggulan');
        $page1->assertSee('Video Lainnya');
        $page1->assertSee('aspect-[9/16] editorial-zoom', false);
        $page1->assertSeeInOrder([
            'Liputan Kegiatan Pembinaan Episode 9',
            'Liputan Kegiatan Pembinaan Episode 8',
            'Liputan Kegiatan Pembinaan Episode 2',
        ]);
        $page1->assertDontSee('Liputan Kegiatan Pembinaan Episode 1');
        $page1->assertDontSee($docVideo->title);
        $page1->assertDontSee('Video Draft Internal Terlarang');
        $page1->assertDontSee('Video Publik Belum Izin Tayang');
        $page1->assertDontSee('Rahasia');
        $page1->assertDontSee('<iframe', false);
        $page1->assertDontSee('Urutan Kurasi');
        $page1->assertSee('editorialFeaturedVideo', false);
        $page1->assertSee('editorialVideoGallery', false);
        $page1->assertSee('<title>Galeri Video Karya Resmi | Portal LPP Semarang</title>', false);

        // 2. Halaman 2 pagination menampilkan video terlama (Episode 1 & Dokumenter 20 hari lalu).
        $page2 = $this->get(route('video.index', ['page' => 2]));
        $page2->assertOk();
        $page2->assertSee('Liputan Kegiatan Pembinaan Episode 1');
        $page2->assertSee($docVideo->title);

        // 2b. Urutan ?urut=terlama membalik urutan tanggal.
        $oldestSort = $this->get(route('video.index', ['urut' => 'terlama']));
        $oldestSort->assertOk();
        $oldestSort->assertSeeInOrder([
            $docVideo->title,
            'Liputan Kegiatan Pembinaan Episode 1',
            'Liputan Kegiatan Pembinaan Episode 2',
        ]);

        // 3. Filter kategori ?kategori=Profil menemukan Video Unggulan juga!
        $profilFilter = $this->get(route('video.index', ['kategori' => 'Profil']));
        $profilFilter->assertOk();
        $profilFilter->assertSee($featured->title);
        $profilFilter->assertDontSee($docVideo->title);

        // 4. Pencarian ?q= aman di judul, sinopsis, dan category_label (termasuk wildcard literal).
        $searchSynopsis = $this->get(route('video.index', ['q' => 'pesisir Semarang']));
        $searchSynopsis->assertOk();
        $searchSynopsis->assertSee($docVideo->title);
        $searchSynopsis->assertDontSee('Liputan Kegiatan Pembinaan Episode 1');

        $searchWildcard = $this->get(route('video.index', ['q' => '100%_Karya']));
        $searchWildcard->assertOk();
        $searchWildcard->assertSee($docVideo->title);
        $searchWildcard->assertDontSee($featured->title);

        // 5. Kategori tak dikenal menampilkan empty state aman.
        $unknownCat = $this->get(route('video.index', ['kategori' => 'TidakAda']));
        $unknownCat->assertOk();
        $unknownCat->assertSee('Video tidak ditemukan');

        // 6. Jumlah query terikat (bebas N+1).
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('video.index'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(5, count($queries), 'Query /video melebihi batas bebas N+1.');
    }

    public function test_about_page_renders_all_dynamic_settings_auto_stats_and_zero_warm_queries(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create();
        $album = Album::factory()->published()->create(['category_id' => $category->id]);
        Photo::factory()->count(5)->create(['album_id' => $album->id]);
        InstagramHighlight::factory()->published()->count(3)->create();
        Video::factory()->published()->count(2)->create();

        app(SiteSettingService::class)->setMany([
            'site_name' => 'Portal Dokumentasi Resmi LPP',
            'site_tagline' => 'Transparansi Informasi & Arsip Pembinaan',
            'about_title' => 'Mengenal Portal Dokumentasi Kami',
            'about_description' => "Paragraf pertama tentang misi portal.\n\nParagraf kedua mengenai proses kurasi visual.\n\nParagraf ketiga tentang komitmen keterbukaan.",
            'about_credit' => 'Tim Humas & Media Kreatif LPP Semarang',
            'about_publication_notice' => 'Seluruh media telah lolos verifikasi privasi WBP.',
            'about_image_path' => 'settings/about/studio-humas.webp',
            'instagram_handle' => '@lppsemarang_official',
            'contact_email' => 'humas.resmi@lppsemarang.id',
            'contact_whatsapp' => '+62 811-2233-4455',
            'contact_address' => 'Jl. Mgr. Sugiyopranoto, Semarang',
            'footer_disclaimer' => 'Konten dokumentasi resmi instansi.',
            'stats_mode' => 'auto',
        ]);

        // 1. Mode auto statistik + seluruh konten dinamis tampil.
        $response = $this->get(route('about.index'));
        $response->assertOk();
        $response->assertSee('<title>Mengenal Portal Dokumentasi Kami | Portal Dokumentasi Resmi LPP</title>', false);
        $response->assertSee('<link rel="canonical" href="'.route('about.index').'">', false);
        $response->assertSee('Paragraf pertama tentang misi portal.');
        $response->assertSee('Paragraf kedua mengenai proses kurasi visual.');
        $response->assertSee('Paragraf ketiga tentang komitmen keterbukaan.');
        $response->assertSee('Tim Humas &amp; Media Kreatif LPP Semarang', false);
        $response->assertSee('Seluruh media telah lolos verifikasi privasi WBP.');
        $response->assertSee(Storage::disk((string) config('media.disk', 'public'))->url('settings/about/studio-humas.webp'), false);
        $response->assertSee('@lppsemarang_official');
        $response->assertSee(route('go.instagram.profile'), false);
        $response->assertSee('mailto:humas.resmi@lppsemarang.id', false);
        $response->assertSee('https://wa.me/6281122334455', false);
        $response->assertSee('Jl. Mgr. Sugiyopranoto, Semarang');
        $response->assertSee(route('gallery.index'), false);
        $response->assertSee(route('instagram.index'), false);
        $response->assertSee(route('video.index'), false);

        // 2. Warm request ke /tentang mengeksekusi 0 query SQL (site_settings & auto_stats sudah ter-cache).
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('about.index'))->assertOk();
        $warmQueries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertCount(0, $warmQueries, 'Warm request GET /tentang seharusnya mengeksekusi 0 query SQL.');

        // 3. Meskipun stats_mode=manual tersimpan, /tentang tetap memakai statistik otomatis CMS (1 album, 3 berita IG, 2 video)
        //    serta tidak merender baris kontak opsional yang dikosongkan.
        app(SiteSettingService::class)->setMany([
            'stats_mode' => 'manual',
            'stats_albums_manual' => '75',
            'stats_photos_manual' => '2400',
            'stats_videos_manual' => '33',
            'contact_whatsapp' => '',
            'contact_email' => '',
        ]);

        $manualResponse = $this->get(route('about.index'));
        $manualResponse->assertOk();
        $manualResponse->assertSee('Dokumentasi');
        $manualResponse->assertSee('Berita');
        $manualResponse->assertSee('Video');
        $manualResponse->assertDontSee('2.400');
        $manualResponse->assertDontSee('https://wa.me/', false);
        $manualResponse->assertDontSee('mailto:', false);
    }

    public function test_admin_pages_include_public_page_links_and_mutations_invalidate_sitemap_cache(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();

        // Tautan "Lihat Publik" tersedia di daftar Admin Album, Instagram, Video, dan tab Tentang Settings.
        $this->actingAs($admin)->get(route('admin.albums.index'))
            ->assertOk()
            ->assertSee('Lihat Publik')
            ->assertSee('href="'.route('gallery.index').'"', false);

        $this->actingAs($admin)->get(route('admin.instagram.index'))
            ->assertOk()
            ->assertSee('Lihat Publik')
            ->assertSee('href="'.route('instagram.index').'"', false);

        $this->actingAs($admin)->get(route('admin.videos.index'))
            ->assertOk()
            ->assertSee('Lihat Publik')
            ->assertSee('href="'.route('video.index').'"', false);

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('href="'.route('about.index').'"', false);

        // Warm sitemap cache lalu pastikan mutasi Instagram, Video, & Settings langsung membatalkan cache sitemap.
        $this->get('/sitemap.xml')->assertOk();
        $this->assertTrue(Cache::has(SitemapController::CACHE_KEY));

        InstagramHighlight::factory()->published()->create();
        $this->assertFalse(Cache::has(SitemapController::CACHE_KEY));

        $this->get('/sitemap.xml')->assertOk();
        $this->assertTrue(Cache::has(SitemapController::CACHE_KEY));

        Video::factory()->published()->create();
        $this->assertFalse(Cache::has(SitemapController::CACHE_KEY));

        $this->get('/sitemap.xml')->assertOk();
        $this->assertTrue(Cache::has(SitemapController::CACHE_KEY));

        app(AdminSiteSettingService::class)->update([
            'about_title' => 'Tentang Portal Diperbarui Admin',
        ]);
        $this->assertFalse(Cache::has(SitemapController::CACHE_KEY));

        // Perubahan dari Admin langsung tampil di Beranda dan halaman /tentang.
        $this->get(route('home'))->assertOk()->assertSee('Tentang Portal Diperbarui Admin');
        $this->get(route('about.index'))->assertOk()->assertSee('Tentang Portal Diperbarui Admin');
    }
}
