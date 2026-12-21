<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\Photo;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_archive_renders_published_albums_and_isolates_draft_and_uncleared(): void
    {
        $this->seed(SiteSettingSeeder::class);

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

        $publishedAlbum = Album::factory()->published()->create([
            'category_id' => $catPembinaan->id,
            'title' => 'Pelatihan Batik Tulis Warga Binaan',
            'slug' => 'pelatihan-batik-tulis',
            'event_date' => '2026-11-18',
            'cover_photo_path' => 'albums/thumb/batik.webp',
        ]);
        Photo::factory()->count(4)->create(['album_id' => $publishedAlbum->id]);

        Album::factory()->draft()->create([
            'category_id' => $catPembinaan->id,
            'title' => 'Album Draft Rahasia Internal',
            'slug' => 'album-draft-rahasia',
        ]);

        Album::factory()->create([
            'category_id' => $catKunjungan->id,
            'title' => 'Album Publik Belum Izin Tayang',
            'slug' => 'album-belum-izin',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);

        $response = $this->get('/galeri');

        $response->assertOk();
        $response->assertSee('Beranda');
        $response->assertSee('Foto Acara');
        $response->assertSee('Pelatihan Batik Tulis Warga Binaan');
        $response->assertSee('18 November 2026');
        $response->assertSee('4 foto');
        $response->assertSee(route('gallery.show', ['slug' => 'pelatihan-batik-tulis']), false);

        // Konten draft & belum izin publik TIDAK BOLEH muncul
        $response->assertDontSee('Album Draft Rahasia Internal');
        $response->assertDontSee('Album Publik Belum Izin Tayang');

        // Bundle halaman publik wajib bersih dari Chart.js / skrip admin
        $response->assertDontSee('admin-charts', false);
    }

    public function test_gallery_archive_supports_safe_search_category_filter_sort_and_pagination_with_query_string(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $catPembinaan = Category::factory()->create([
            'name' => 'Pembinaan',
            'slug' => 'pembinaan',
            'sort_order' => 1,
        ]);
        $catHariBesar = Category::factory()->create([
            'name' => 'Hari Besar',
            'slug' => 'hari-besar',
            'sort_order' => 2,
        ]);

        // 14 album kategori pembinaan untuk menguji pagination (9 per halaman, muncul mulai 10 data) + pencarian + urutan
        for ($i = 1; $i <= 14; $i++) {
            $day = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Album::factory()->published()->create([
                'category_id' => $catPembinaan->id,
                'title' => "Workshop Kriya Mandiri Sesi {$i}",
                'slug' => "workshop-kriya-sesi-{$i}",
                'description' => $i === 1 ? 'Pelatihan batik spesial 100% ramah lingkungan.' : 'Deskripsi umum kegiatan pembinaan.',
                'event_date' => "2026-10-{$day}",
            ]);
        }

        Album::factory()->published()->create([
            'category_id' => $catHariBesar->id,
            'title' => 'Upacara Hari Kemerdekaan',
            'slug' => 'upacara-hari-kemerdekaan',
            'description' => 'Peringatan hari kemerdekaan bersama jajaran.',
            'event_date' => '2026-08-17',
        ]);

        // 1. Filter kategori + pagination halaman 1 -> harus mempertahankan query string pada link halaman 2
        $page1 = $this->get('/galeri?kategori=pembinaan&q=Kriya&urut=terbaru');
        $page1->assertOk();
        $page1->assertSee('Workshop Kriya Mandiri Sesi 14');
        $page1->assertSee('Workshop Kriya Mandiri Sesi 6');
        $page1->assertDontSee('Workshop Kriya Mandiri Sesi 5');
        $page1->assertDontSee('Upacara Hari Kemerdekaan');
        $page1->assertSee('kategori=pembinaan', false);
        $page1->assertSee('q=Kriya', false);
        $page1->assertSee('urut=terbaru', false);
        $page1->assertSee('page=2', false);

        // 2. Halaman 2 memuat sisa 5 album paling lama
        $page2 = $this->get('/galeri?kategori=pembinaan&q=Kriya&urut=terbaru&page=2');
        $page2->assertOk();
        $page2->assertSee('Workshop Kriya Mandiri Sesi 5');
        $page2->assertSee('Workshop Kriya Mandiri Sesi 1');
        $page2->assertDontSee('Workshop Kriya Mandiri Sesi 14');

        // 3. Urutan terlama menampilkan Sesi 1 lebih dulu daripada Sesi 14
        $oldest = $this->get('/galeri?kategori=pembinaan&urut=terlama');
        $oldest->assertOk();
        $oldest->assertSee('Workshop Kriya Mandiri Sesi 1');
        $oldest->assertDontSee('Workshop Kriya Mandiri Sesi 14');

        // 4. Pencarian deskripsi + karakter wildcard LIKE (%) ter-escape aman (hanya cocok album dengan literal "100%")
        $wildcardSearch = $this->get('/galeri?q=100%25');
        $wildcardSearch->assertOk();
        $wildcardSearch->assertSee('Workshop Kriya Mandiri Sesi 1');
        $wildcardSearch->assertDontSee('Workshop Kriya Mandiri Sesi 2');
        $wildcardSearch->assertDontSee('Upacara Hari Kemerdekaan');

        // 5. Empty state + tombol Reset Filter saat pencarian atau kategori tidak ditemukan
        $emptySearch = $this->get('/galeri?q=kata-kunci-tidak-ada-xyz');
        $emptySearch->assertOk();
        $emptySearch->assertSee('Album tidak ditemukan');
        $emptySearch->assertSee('Reset Filter');

        $unknownCategory = $this->get('/galeri?kategori=kategori-palsu');
        $unknownCategory->assertOk();
        $unknownCategory->assertSee('Album tidak ditemukan');
        $unknownCategory->assertSee('Reset Filter');
    }

    public function test_album_detail_renders_full_metadata_share_actions_ordered_photos_lightbox_and_related_albums(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $catPembinaan = Category::factory()->create([
            'name' => 'Pembinaan',
            'slug' => 'pembinaan',
            'sort_order' => 1,
        ]);
        $catLain = Category::factory()->create([
            'name' => 'Kunjungan',
            'slug' => 'kunjungan',
            'sort_order' => 2,
        ]);

        $album = Album::factory()->published()->create([
            'category_id' => $catPembinaan->id,
            'title' => 'Pameran Karya Batik & Rajut 2026',
            'slug' => 'pameran-karya-batik-rajut-2026',
            'event_date' => '2026-12-05',
            'description' => "Paragraf pembuka pameran karya.\n\nParagraf kedua mengenai antusiasme pengunjung.",
            'photographer' => 'Rafif — Tim Humas LPP Semarang',
            'cover_photo_path' => 'albums/thumb/pameran-cover.webp',
        ]);

        // Sengaja dibuat tidak berurutan untuk menguji sort_order ASC lalu id ASC
        $photoSecond = Photo::factory()->create([
            'album_id' => $album->id,
            'thumb_path' => 'albums/thumb/foto-kedua.webp',
            'large_path' => 'albums/large/foto-kedua.webp',
            'caption' => 'Caption foto kedua pameran karya.',
            'alt_text' => 'Pengunjung mengamati kain batik tulis di stan pameran',
            'sort_order' => 2,
        ]);

        $photoFirst = Photo::factory()->create([
            'album_id' => $album->id,
            'thumb_path' => 'albums/thumb/foto-pertama.webp',
            'large_path' => 'albums/large/foto-pertama.webp',
            'caption' => 'Caption foto pertama pembukaan acara.',
            'alt_text' => '', // Harus fallback aman ke caption / judul album (tidak boleh alt kosong)
            'sort_order' => 1,
        ]);

        $photoThird = Photo::factory()->create([
            'album_id' => $album->id,
            'thumb_path' => 'albums/thumb/foto-ketiga.webp',
            'large_path' => 'albums/large/foto-ketiga.webp',
            'caption' => '',
            'alt_text' => '', // Harus fallback aman mengandung judul album
            'sort_order' => 3,
        ]);

        // 2 album terkait di kategori sama + 2 album di kategori lain + 1 album draft (tidak boleh masuk)
        $relatedSame1 = Album::factory()->published()->create([
            'category_id' => $catPembinaan->id,
            'title' => 'Terkait Pembinaan Terbaru',
            'slug' => 'terkait-pembinaan-terbaru',
            'event_date' => '2026-11-20',
        ]);
        $relatedSame2 = Album::factory()->published()->create([
            'category_id' => $catPembinaan->id,
            'title' => 'Terkait Pembinaan Sebelumnya',
            'slug' => 'terkait-pembinaan-sebelumnya',
            'event_date' => '2026-10-15',
        ]);
        $relatedOtherNewest = Album::factory()->published()->create([
            'category_id' => $catLain->id,
            'title' => 'Terkait Kunjungan Terbaru',
            'slug' => 'terkait-kunjungan-terbaru',
            'event_date' => '2026-12-10',
        ]);
        $relatedOtherOldest = Album::factory()->published()->create([
            'category_id' => $catLain->id,
            'title' => 'Kunjungan Lama Tidak Masuk Top 3',
            'slug' => 'kunjungan-lama-tidak-masuk',
            'event_date' => '2026-01-10',
        ]);
        Album::factory()->draft()->create([
            'category_id' => $catPembinaan->id,
            'title' => 'Album Draft Tidak Boleh Muncul di Terkait',
            'slug' => 'draft-terkait-terlarang',
            'event_date' => '2026-12-16',
        ]);

        $response = $this->get('/galeri/pameran-karya-batik-rajut-2026');

        $response->assertOk();

        // Header album, breadcrumb, metadata, deskripsi & tombol berbagi (FR-07)
        $response->assertSee('Beranda');
        $response->assertSee('Foto Acara');
        $response->assertSee('Pameran Karya Batik &amp; Rajut 2026', false);
        $response->assertSee('05 Desember 2026');
        $response->assertSee('3 foto');
        $response->assertSee('Rafif — Tim Humas LPP Semarang');
        $response->assertSee('Paragraf pembuka pameran karya.');
        $response->assertSee('Paragraf kedua mengenai antusiasme pengunjung.');
        $response->assertSee('Salin Tautan Album');
        $response->assertSee('Bagikan ke WhatsApp');
        $response->assertSee('https://wa.me/?text=', false);

        // Urutan foto terjamin sort_order ASC (foto-pertama sebelum foto-kedua sebelum foto-ketiga)
        $response->assertSeeInOrder([
            "trigger-foto-{$photoFirst->id}",
            "trigger-foto-{$photoSecond->id}",
            "trigger-foto-{$photoThird->id}",
        ], false);

        // Semua tag <img> di grid memakai thumb_url + loading="lazy" + alt deskriptif non-kosong
        $thumb1Url = Storage::disk((string) config('media.disk', 'public'))->url('albums/thumb/foto-pertama.webp');
        $large1Url = Storage::disk((string) config('media.disk', 'public'))->url('albums/large/foto-pertama.webp');
        $response->assertSee($thumb1Url, false);
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('alt="Caption foto pertama pembukaan acara."', false);
        $response->assertSee('alt="Pengunjung mengamati kain batik tulis di stan pameran"', false);
        $response->assertSee('alt="Pameran Karya Batik &amp; Rajut 2026 - Foto 3"', false);

        // large_url hanya ada di payload JSON Lightbox (bukan pada atribut src tag <img> grid awal)
        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertStringNotContainsString('src="'.$large1Url.'"', $html);
        $this->assertTrue(
            preg_match("/editorialAlbumGallery\(JSON\.parse\('([^']+)'\)\)/", $html, $jsMatch) === 1,
            'Payload JSON editorialAlbumGallery tidak ditemukan pada HTML.'
        );
        /** @var string $jsonString */
        $jsonString = json_decode('"'.$jsMatch[1].'"', true, 512, JSON_THROW_ON_ERROR);
        /** @var array<string, mixed> $decodedConfig */
        $decodedConfig = json_decode($jsonString, true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(3, $decodedConfig['photos']);
        $this->assertSame($large1Url, $decodedConfig['photos'][0]['large_url']);
        $this->assertSame('Caption foto pertama pembukaan acara.', $decodedConfig['photos'][0]['caption']);
        $this->assertSame('foto-'.$photoFirst->id, $decodedConfig['photos'][0]['hash']);

        // Pastikan seluruh tag <img> statis di halaman memiliki atribut alt non-kosong
        preg_match_all('/<img\b[^>]*>/i', $html, $imgTags);
        $this->assertNotEmpty($imgTags[0]);
        foreach ($imgTags[0] as $imgTag) {
            if (str_contains($imgTag, ':alt=')) {
                continue; // template Alpine x-if untuk Lightbox
            }
            $this->assertMatchesRegularExpression('/\balt="[^"]+"/i', $imgTag, 'Ditemukan tag <img> tanpa alt deskriptif: '.$imgTag);
        }

        // Atribut aksesibilitas Dialog Lightbox & fitur Salin Tautan Foto
        $response->assertSee('role="dialog"', false);
        $response->assertSee('aria-modal="true"', false);
        $response->assertSee('Salin Tautan Foto');
        $response->assertSee('Foto sebelumnya');
        $response->assertSee('Foto berikutnya');

        // Album terkait: maks 3 (2 kategori sama + 1 kategori lain terbaru), bebas draft & album ke-4
        $response->assertSee($relatedSame1->title);
        $response->assertSee($relatedSame2->title);
        $response->assertSee($relatedOtherNewest->title);
        $response->assertDontSee($relatedOtherOldest->title);
        $response->assertDontSee('Album Draft Tidak Boleh Muncul di Terkait');

        // SEO & Open Graph dinamis album (og:type=article + og:image absolut)
        $response->assertSee('property="og:type" content="article"', false);
        $expectedCoverAbs = Storage::disk((string) config('media.disk', 'public'))->url('albums/thumb/pameran-cover.webp');
        $expectedCoverAbs = str_starts_with($expectedCoverAbs, 'http') ? $expectedCoverAbs : url($expectedCoverAbs);
        $response->assertSee('property="og:image" content="'.$expectedCoverAbs.'"', false);

        // Bebas skrip admin
        $response->assertDontSee('admin-charts', false);
    }

    public function test_album_detail_returns_404_for_draft_uncleared_or_nonexistent_slug(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create();

        $draftAlbum = Album::factory()->draft()->create([
            'category_id' => $category->id,
            'slug' => 'album-rahasia-draft',
        ]);

        $unclearedAlbum = Album::factory()->create([
            'category_id' => $category->id,
            'slug' => 'album-publik-belum-clear',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);

        $this->get('/galeri/'.$draftAlbum->slug)->assertNotFound();
        $this->get('/galeri/'.$unclearedAlbum->slug)->assertNotFound();
        $this->get('/galeri/slug-tidak-pernah-ada')->assertNotFound();
    }

    public function test_album_detail_handles_single_photo_and_zero_photo_albums_cleanly(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create();

        $singlePhotoAlbum = Album::factory()->published()->create([
            'category_id' => $category->id,
            'title' => 'Album Satu Foto',
            'slug' => 'album-satu-foto',
            'photographer' => null,
        ]);
        Photo::factory()->create([
            'album_id' => $singlePhotoAlbum->id,
            'caption' => 'Satu-satunya foto dalam album.',
            'alt_text' => 'Potret kegiatan tunggal',
        ]);

        $singleResponse = $this->get('/galeri/album-satu-foto');
        $singleResponse->assertOk();
        $singleResponse->assertSee('1 foto');
        $singleResponse->assertSee('role="dialog"', false);
        // Album 1 foto tidak boleh merender tombol prev/next Lightbox
        $singleResponse->assertDontSee('aria-label="Foto sebelumnya"', false);
        $singleResponse->assertDontSee('aria-label="Foto berikutnya"', false);
        $singleResponse->assertDontSee('Fotografer:', false);

        $zeroPhotoAlbum = Album::factory()->published()->create([
            'category_id' => $category->id,
            'title' => 'Album Belum Berfoto',
            'slug' => 'album-belum-berfoto',
        ]);

        $zeroResponse = $this->get('/galeri/album-belum-berfoto');
        $zeroResponse->assertOk();
        $zeroResponse->assertSee('0 foto');
        $zeroResponse->assertSee('Belum ada foto pada album ini');
        $zeroResponse->assertDontSee('role="dialog"', false);
    }

    public function test_gallery_archive_and_detail_execute_bounded_queries_without_n_plus_one(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $categories = Category::factory()->count(4)->create();
        $targetAlbum = null;

        foreach ($categories as $catIndex => $category) {
            $albums = Album::factory()->published()->count(3)->create([
                'category_id' => $category->id,
            ]);

            foreach ($albums as $albumIndex => $album) {
                Photo::factory()->count(5)->create(['album_id' => $album->id]);
                if ($catIndex === 0 && $albumIndex === 0) {
                    $targetAlbum = $album;
                }
            }
        }

        // Warm site_settings cache
        $this->get('/galeri')->assertOk();

        // 1. Audit query /galeri (12 album dengan foto & kategori)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/galeri')->assertOk();
        $archiveQueries = DB::getQueryLog();
        DB::disableQueryLog();

        // categories (1) + albums count (1) + albums page (1) + eager categories (1) = 4 query konstan
        $this->assertLessThanOrEqual(
            5,
            count($archiveQueries),
            'Terdeteksi query berlebih/N+1 pada GET /galeri: '.count($archiveQueries).' query.'
        );

        // 2. Audit query /galeri/{slug}
        $this->assertNotNull($targetAlbum);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/galeri/'.$targetAlbum->slug)->assertOk();
        $detailQueries = DB::getQueryLog();
        DB::disableQueryLog();

        // album (1) + eager category (1) + eager photos (1) + related albums (1) + eager related categories (1) = 5 query konstan
        $this->assertLessThanOrEqual(
            6,
            count($detailQueries),
            'Terdeteksi query berlebih/N+1 pada GET /galeri/{slug}: '.count($detailQueries).' query.'
        );
    }
}
