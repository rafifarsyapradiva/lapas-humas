<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminVideoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_all_video_routes(): void
    {
        $video = Video::factory()->create();

        $this->get(route('admin.videos.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.videos.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.videos.store'), [])->assertRedirect(route('admin.login'));
        $this->get(route('admin.videos.edit', $video))->assertRedirect(route('admin.login'));
        $this->put(route('admin.videos.update', $video), [])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.videos.destroy', $video))->assertRedirect(route('admin.login'));
    }

    public function test_video_index_supports_search_category_status_filters_and_pagination(): void
    {
        $admin = User::factory()->create();

        Video::factory()->published()->featured()->create([
            'title' => 'Profil Pembinaan Kemandirian',
            'category_label' => 'Profil',
            'video_date' => '2026-11-10',
            'sort_order' => 1,
        ]);

        Video::factory()->draft()->create([
            'title' => 'Aftermovie Pelatihan Batik',
            'category_label' => 'Aftermovie',
            'synopsis' => 'Dokumentasi khusus pelatihan batik pesisir.',
            'video_date' => '2026-11-12',
            'sort_order' => 2,
        ]);

        Video::factory()->create([
            'title' => 'Dokumenter Menunggu Izin',
            'category_label' => 'Dokumenter',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
            'sort_order' => 3,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.videos.index'))
            ->assertOk()
            ->assertSee('Profil Pembinaan Kemandirian')
            ->assertSee('Video Unggulan')
            ->assertSee('Aftermovie Pelatihan Batik')
            ->assertDontSee('Peran Kreator')
            ->assertDontSee('<th>Durasi</th>', false);

        $this->actingAs($admin)
            ->get(route('admin.videos.index', ['search' => 'batik pesisir']))
            ->assertOk()
            ->assertSee('Aftermovie Pelatihan Batik')
            ->assertDontSee('Profil Pembinaan Kemandirian');

        $this->actingAs($admin)
            ->get(route('admin.videos.index', ['category_label' => 'Profil']))
            ->assertOk()
            ->assertSee('Profil Pembinaan Kemandirian')
            ->assertDontSee('Aftermovie Pelatihan Batik');

        $this->actingAs($admin)
            ->get(route('admin.videos.index', ['status' => 'pending_clearance']))
            ->assertOk()
            ->assertSee('Dokumenter Menunggu Izin')
            ->assertDontSee('Profil Pembinaan Kemandirian');

        Video::factory()->count(13)->create();
        $pageTwo = $this->actingAs($admin)->get(route('admin.videos.index', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertSame(2, $pageTwo->viewData('videos')->currentPage());
    }

    public function test_video_crud_validates_embed_whitelist_normalizes_url_and_manages_thumbnails(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        // 1. Tolak URL berbahaya & domain asing (PRD Bagian 9).
        foreach ([
            'javascript:alert(1)',
            'https://evil.example.com/embed/12345',
            'https://youtube.com.evil.test/watch?v=aqz-KE-bpKQ',
            'https://www.youtube.com/watch?v=aqz-KE-bpKQ<script>',
        ] as $unsafeUrl) {
            $this->actingAs($admin)
                ->from(route('admin.videos.create'))
                ->post(route('admin.videos.store'), [
                    'title' => 'Video Tidak Aman',
                    'embed_url' => $unsafeUrl,
                    'sort_order' => 1,
                    'is_featured' => '0',
                    'status' => PublishStatus::Draft->value,
                    'is_cleared_for_public' => '0',
                ])
                ->assertRedirect(route('admin.videos.create'))
                ->assertSessionHasErrors('embed_url');
        }

        $this->assertDatabaseCount('videos', 0);

        // 2. Tolak status Publik tanpa checklist izin publikasi (FR-13).
        $this->actingAs($admin)
            ->from(route('admin.videos.create'))
            ->post(route('admin.videos.store'), [
                'title' => 'Video Tanpa Izin',
                'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'sort_order' => 1,
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '0',
            ])
            ->assertRedirect(route('admin.videos.create'))
            ->assertSessionHasErrors('is_cleared_for_public');

        // 3. Create valid dengan link YouTube biasa + tanpa thumbnail kustom -> URL dinormalkan + fallback thumb YouTube.
        $this->actingAs($admin)
            ->post(route('admin.videos.store'), [
                'title' => 'Liputan Hari Bakti Pemasyarakatan',
                'slug' => '',
                'category_label' => 'Aftermovie',
                'embed_url' => 'https://youtu.be/aqz-KE-bpKQ?si=test123',
                'video_date' => '2026-11-25',
                'synopsis' => 'Rangkuman acara peringatan Hari Bakti Pemasyarakatan.',
                'sort_order' => 1,
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'))
            ->assertSessionHas('success');

        $video = Video::query()->firstOrFail();
        $this->assertSame('liputan-hari-bakti-pemasyarakatan', $video->slug);
        $this->assertSame('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?rel=0', $video->embed_url);
        $this->assertSame('2026-11-25', $video->video_date?->format('Y-m-d'));
        $this->assertNull($video->thumbnail_path);
        $this->assertSame('https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg', $video->thumbnail_url);

        // 4. Create video kedua dengan judul identik -> auto-slug unik (-2) + thumbnail kustom WebP + Vimeo normalisasi.
        $this->actingAs($admin)
            ->post(route('admin.videos.store'), [
                'title' => 'Liputan Hari Bakti Pemasyarakatan',
                'slug' => '',
                'category_label' => 'Dokumenter',
                'embed_url' => 'https://vimeo.com/76979871',
                'video_date' => '2026-11-26',
                'sort_order' => 2,
                'thumbnail' => UploadedFile::fake()->image('video-cover-1.jpg', 1600, 900),
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $secondVideo = Video::query()->where('id', '!=', $video->id)->firstOrFail();
        $this->assertSame('liputan-hari-bakti-pemasyarakatan-2', $secondVideo->slug);
        $this->assertSame('https://player.vimeo.com/video/76979871', $secondVideo->embed_url);
        $this->assertNotNull($secondVideo->thumbnail_path);
        $this->assertStringStartsWith('videos/', (string) $secondVideo->thumbnail_path);
        $this->assertStringEndsWith('.webp', (string) $secondVideo->thumbnail_path);
        Storage::disk('public')->assertExists((string) $secondVideo->thumbnail_path);

        $firstCustomThumb = (string) $secondVideo->thumbnail_path;

        // 5. Update ganti thumbnail kustom -> thumbnail lama otomatis terhapus.
        $this->actingAs($admin)
            ->put(route('admin.videos.update', $secondVideo), [
                'title' => $secondVideo->title,
                'slug' => $secondVideo->slug,
                'category_label' => 'Dokumenter',
                'embed_url' => 'https://vimeo.com/76979871',
                'video_date' => '2026-11-27',
                'sort_order' => 2,
                'thumbnail' => UploadedFile::fake()->image('video-cover-2.png', 1280, 720),
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $secondVideo->refresh();
        $secondCustomThumb = (string) $secondVideo->thumbnail_path;
        $this->assertNotSame($firstCustomThumb, $secondCustomThumb);
        Storage::disk('public')->assertMissing($firstCustomThumb);
        Storage::disk('public')->assertExists($secondCustomThumb);

        // 6. Update dengan remove_thumbnail = 1 -> hapus file fisik dan set thumbnail_path = null.
        $this->actingAs($admin)
            ->put(route('admin.videos.update', $secondVideo), [
                'title' => $secondVideo->title,
                'slug' => $secondVideo->slug,
                'category_label' => 'Dokumenter',
                'embed_url' => 'https://www.youtube.com/watch?v=ysz5S6PUM-U',
                'sort_order' => 2,
                'remove_thumbnail' => '1',
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $secondVideo->refresh();
        $this->assertNull($secondVideo->thumbnail_path);
        Storage::disk('public')->assertMissing($secondCustomThumb);

        // 7. Upload ulang thumbnail lalu hapus video -> record dan file fisik terhapus bersih.
        $this->actingAs($admin)
            ->put(route('admin.videos.update', $secondVideo), [
                'title' => $secondVideo->title,
                'slug' => $secondVideo->slug,
                'embed_url' => 'https://www.youtube.com/watch?v=ysz5S6PUM-U',
                'sort_order' => 2,
                'thumbnail' => UploadedFile::fake()->image('video-cover-3.jpg', 1280, 720),
                'is_featured' => '0',
                'status' => PublishStatus::Draft->value,
                'is_cleared_for_public' => '0',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $thirdCustomThumb = (string) $secondVideo->fresh()->thumbnail_path;
        Storage::disk('public')->assertExists($thirdCustomThumb);

        $this->actingAs($admin)
            ->delete(route('admin.videos.destroy', $secondVideo))
            ->assertRedirect(route('admin.videos.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('videos', ['id' => $secondVideo->id]);
        Storage::disk('public')->assertMissing($thirdCustomThumb);
    }

    public function test_only_one_video_can_be_featured_at_a_time_across_create_and_update(): void
    {
        $admin = User::factory()->create();

        // Video 1 dibuat sebagai Video Unggulan.
        $this->actingAs($admin)
            ->post(route('admin.videos.store'), [
                'title' => 'Video Unggulan Pertama',
                'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'sort_order' => 1,
                'is_featured' => '1',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $video1 = Video::query()->where('title', 'Video Unggulan Pertama')->firstOrFail();
        $this->assertTrue($video1->is_featured);
        $this->assertSame(1, Video::query()->featured()->count());

        // Video 2 dibuat sebagai Video Unggulan -> Video 1 otomatis di-unset.
        $this->actingAs($admin)
            ->post(route('admin.videos.store'), [
                'title' => 'Video Unggulan Kedua',
                'embed_url' => 'https://youtu.be/ysz5S6PUM-U',
                'sort_order' => 2,
                'is_featured' => '1',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $video2 = Video::query()->where('title', 'Video Unggulan Kedua')->firstOrFail();
        $this->assertFalse($video1->fresh()->is_featured);
        $this->assertTrue($video2->fresh()->is_featured);
        $this->assertSame(1, Video::query()->featured()->count());

        // Video 3 dibuat biasa, lalu di-update menjadi Unggulan -> Video 2 otomatis di-unset.
        $video3 = Video::factory()->published()->create([
            'title' => 'Video Ketiga',
            'embed_url' => 'https://vimeo.com/76979871',
            'is_featured' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.videos.update', $video3), [
                'title' => 'Video Ketiga',
                'slug' => $video3->slug,
                'embed_url' => 'https://vimeo.com/76979871',
                'sort_order' => 3,
                'is_featured' => '1',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $this->assertFalse($video1->fresh()->is_featured);
        $this->assertFalse($video2->fresh()->is_featured);
        $this->assertTrue($video3->fresh()->is_featured);
        $this->assertSame(1, Video::query()->featured()->count());
    }

    public function test_video_crud_supports_instagram_embed_and_all_thumbnail_aspect_ratios_and_renders_safely_on_public_page(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        // 1. URL Instagram tidak valid (profil / stories / domain palsu) wajib ditolak.
        foreach ([
            'https://www.instagram.com/lapasperempuansemarang/',
            'https://www.instagram.com/stories/lapasperempuansemarang/12345/',
            'https://instagram.com.evil.test/reel/DgcPzWSRdSU/',
        ] as $invalidInstagramUrl) {
            $this->actingAs($admin)
                ->from(route('admin.videos.create'))
                ->post(route('admin.videos.store'), [
                    'title' => 'Instagram Tidak Valid',
                    'embed_url' => $invalidInstagramUrl,
                    'sort_order' => 1,
                    'is_featured' => '0',
                    'status' => PublishStatus::Draft->value,
                    'is_cleared_for_public' => '0',
                ])
                ->assertRedirect(route('admin.videos.create'))
                ->assertSessionHasErrors('embed_url');
        }

        // 2. Create video Instagram Reel dengan thumbnail vertikal 9:16 (1080x1920 -> tersimpan utuh 900x1600 WebP).
        $this->actingAs($admin)
            ->post(route('admin.videos.store'), [
                'title' => 'Reels Karya Pembinaan Warga Binaan',
                'slug' => '',
                'category_label' => 'Reels/Short',
                'embed_url' => 'https://www.instagram.com/reel/DgcPzWSRdSU/',
                'video_date' => '2026-12-01',
                'synopsis' => 'Cuplikan Reels kegiatan pembinaan kemandirian.',
                'sort_order' => 1,
                'thumbnail' => UploadedFile::fake()->image('reels-poster.jpg', 1080, 1920),
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'))
            ->assertSessionHas('success');

        $video = Video::query()->where('slug', 'reels-karya-pembinaan-warga-binaan')->firstOrFail();
        $this->assertSame('https://www.instagram.com/reel/DgcPzWSRdSU/embed/', $video->embed_url);
        $this->assertSame('instagram', $video->provider);
        $this->assertSame('Instagram', $video->provider_label);
        $this->assertSame('https://www.instagram.com/reel/DgcPzWSRdSU/', $video->external_url);

        $imageService = app(\App\Services\ImageService::class);
        $storedVertical = $imageService->manager()->read((string) Storage::disk('public')->get((string) $video->thumbnail_path));
        $this->assertSame(900, $storedVertical->width());
        $this->assertSame(1600, $storedVertical->height());

        // 3. Update idempoten memakai URL embed tersimpan + ganti thumbnail 1:1 (1200x1200 -> 1200x1200 tanpa crop).
        $this->actingAs($admin)
            ->put(route('admin.videos.update', $video), [
                'title' => $video->title,
                'slug' => $video->slug,
                'category_label' => 'Reels/Short',
                'embed_url' => $video->embed_url,
                'video_date' => '2026-12-02',
                'synopsis' => 'Cuplikan Reels diperbarui.',
                'sort_order' => 1,
                'thumbnail' => UploadedFile::fake()->image('square-poster.png', 1200, 1200),
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $video->refresh();
        $this->assertSame('https://www.instagram.com/reel/DgcPzWSRdSU/embed/', $video->embed_url);
        $storedSquare = $imageService->manager()->read((string) Storage::disk('public')->get((string) $video->thumbnail_path));
        $this->assertSame(1200, $storedSquare->width());
        $this->assertSame(1200, $storedSquare->height());

        // 4. Daftar admin menampilkan label platform Instagram & kartu thumbnail 9:16 + form edit tetap valid.
        $this->actingAs($admin)
            ->get(route('admin.videos.index'))
            ->assertOk()
            ->assertSee('Instagram')
            ->assertSee('aspect-[9/16]', false)
            ->assertSee('object-cover', false);

        $this->actingAs($admin)
            ->get(route('admin.videos.edit', $video))
            ->assertOk()
            ->assertSee('URL Video YouTube / Vimeo / Instagram')
            ->assertSee('aspect-[9/16]', false)
            ->assertSee('object-cover', false);

        // 5. Halaman publik /video menampilkan video Instagram dengan 0 <iframe> awal, rasio 9:16, & fallback URL.
        $this->seed(\Database\Seeders\SiteSettingSeeder::class);
        $publicResponse = $this->get(route('video.index'));
        $publicResponse->assertOk();
        $publicResponse->assertDontSee('<iframe', false);
        $publicResponse->assertSee('Reels Karya Pembinaan Warga Binaan');
        $publicResponse->assertSee('Instagram');
        $publicResponse->assertSee('https://www.instagram.com/reel/DgcPzWSRdSU/', false);
        $publicResponse->assertSee('aspect-[9/16]', false);
        $publicResponse->assertSee('object-cover', false);
    }

    public function test_video_crud_supports_local_mp4_upload_hybrid_with_instagram_and_rejects_fake_video_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        // Header ISO BMFF MP4 valid agar finfo mendeteksi video/mp4 secara nyata.
        $validMp4Bytes = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64);

        // 1. Tolak jika baik embed_url maupun video_file kosong.
        $this->actingAs($admin)
            ->from(route('admin.videos.create'))
            ->post(route('admin.videos.store'), [
                'title' => 'Video Tanpa Sumber',
                'embed_url' => '',
                'sort_order' => 1,
                'is_featured' => '0',
                'status' => PublishStatus::Draft->value,
                'is_cleared_for_public' => '0',
            ])
            ->assertRedirect(route('admin.videos.create'))
            ->assertSessionHasErrors('embed_url');

        // 2. Tolak file teks palsu yang di-rename menjadi .mp4.
        $this->actingAs($admin)
            ->from(route('admin.videos.create'))
            ->post(route('admin.videos.store'), [
                'title' => 'Video Palsu',
                'embed_url' => 'https://www.instagram.com/reel/DgcPzWSRdSU/',
                'video_file' => UploadedFile::fake()->createWithContent('fake.mp4', '<?php echo "not a video";'),
                'sort_order' => 1,
                'is_featured' => '0',
                'status' => PublishStatus::Draft->value,
                'is_cleared_for_public' => '0',
            ])
            ->assertRedirect(route('admin.videos.create'))
            ->assertSessionHasErrors('video_file');

        // 3. Create hybrid: URL Instagram + file MP4 lokal -> keduanya tersimpan & bisa diputar lokal di publik.
        $this->actingAs($admin)
            ->post(route('admin.videos.store'), [
                'title' => 'Reels Barista Kalcer Hybrid',
                'slug' => '',
                'category_label' => 'Reels/Short',
                'embed_url' => 'https://www.instagram.com/reel/DgcPzWSRdSU/',
                'video_file' => UploadedFile::fake()->createWithContent('barista.mp4', $validMp4Bytes),
                'video_date' => '2026-12-05',
                'sort_order' => 1,
                'is_featured' => '1',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'))
            ->assertSessionHas('success');

        $video = Video::query()->where('slug', 'reels-barista-kalcer-hybrid')->firstOrFail();
        $this->assertSame('https://www.instagram.com/reel/DgcPzWSRdSU/embed/', $video->embed_url);
        $this->assertNotNull($video->video_path);
        $this->assertStringStartsWith('videos/media/', (string) $video->video_path);
        $this->assertTrue($video->has_local_video);
        $this->assertSame('Instagram', $video->provider_label);
        Storage::disk('public')->assertExists((string) $video->video_path);

        $firstVideoPath = (string) $video->video_path;

        // 4. Halaman publik /video tetap 0 <iframe> & 0 <video> pada HTML awal, tapi mengirim video_file_url ke Alpine.
        $this->seed(\Database\Seeders\SiteSettingSeeder::class);
        $publicResponse = $this->get(route('video.index'));
        $publicResponse->assertOk();
        $publicResponse->assertDontSee('<iframe', false);
        $publicResponse->assertDontSee('<video', false);
        $publicResponse->assertSee('Reels Barista Kalcer Hybrid');
        $publicResponse->assertSee(basename($firstVideoPath), false);
        $publicResponse->assertSee('videoFileUrl', false);

        // 5. Update ganti file MP4 -> file lama otomatis terhapus.
        $this->actingAs($admin)
            ->put(route('admin.videos.update', $video), [
                'title' => $video->title,
                'slug' => $video->slug,
                'category_label' => 'Reels/Short',
                'embed_url' => '',
                'video_file' => UploadedFile::fake()->createWithContent('barista-v2.mp4', $validMp4Bytes),
                'sort_order' => 1,
                'is_featured' => '1',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $video->refresh();
        $this->assertNull($video->embed_url);
        $this->assertSame('Video Lokal', $video->provider_label);
        $secondVideoPath = (string) $video->video_path;
        $this->assertNotSame($firstVideoPath, $secondVideoPath);
        Storage::disk('public')->assertMissing($firstVideoPath);
        Storage::disk('public')->assertExists($secondVideoPath);

        // 6. Hapus record video -> file MP4 fisik ikut terhapus bersih.
        $this->actingAs($admin)
            ->delete(route('admin.videos.destroy', $video))
            ->assertRedirect(route('admin.videos.index'));

        $this->assertDatabaseMissing('videos', ['id' => $video->id]);
        Storage::disk('public')->assertMissing($secondVideoPath);
    }

    public function test_video_categories_sync_with_master_categories_and_rename_updates_all_related_videos(): void
    {
        $admin = User::factory()->create();

        $masterCategory = Category::factory()->create([
            'name' => 'Kerohanian',
            'slug' => 'kerohanian',
            'sort_order' => 1,
        ]);

        // 1. Form tambah/edit video menampilkan seluruh kategori sistem dari Kategori Kegiatan, tanpa Durasi & Peran Kreator.
        $this->actingAs($admin)
            ->get(route('admin.videos.create'))
            ->assertOk()
            ->assertSee('Kerohanian')
            ->assertSee('name="video_date"', false)
            ->assertDontSee('name="duration"', false)
            ->assertDontSee('name="creator_role"', false);

        // 2. Simpan video dengan kategori manual baru ("Liputan Khusus") dan tanpa video_date -> auto tanggal hari ini + auto masuk Kategori Kegiatan.
        $this->actingAs($admin)
            ->post(route('admin.videos.store'), [
                'title' => 'Video Kategori Baru',
                'category_label' => 'Liputan Khusus',
                'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'sort_order' => 1,
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Liputan Khusus']);
        $newCategory = Category::query()->where('name', 'Liputan Khusus')->firstOrFail();

        $videoA = Video::query()->where('title', 'Video Kategori Baru')->firstOrFail();
        $this->assertSame($newCategory->id, $videoA->category_id);
        $this->assertSame('Liputan Khusus', $videoA->category_label);
        $this->assertSame(now()->format('Y-m-d'), $videoA->video_date?->format('Y-m-d'));

        // Video kedua dengan kategori sama ("Liputan Khusus").
        $videoB = Video::factory()->published()->create([
            'title' => 'Video Kedua Kategori Sama',
            'category_id' => $newCategory->id,
            'category_label' => 'Liputan Khusus',
        ]);

        // Video ketiga legacy tanpa category_id tapi label sama.
        $videoC = Video::factory()->published()->create([
            'title' => 'Video Legacy Label Sama',
            'category_id' => null,
            'category_label' => 'Liputan Khusus',
        ]);

        // 3. Ubah nama kategori di menu Kategori Kegiatan -> SEMUA video terkait otomatis terupdate!
        $this->actingAs($admin)
            ->put(route('admin.categories.update', $newCategory), [
                'name' => 'Liputan Utama',
                'slug' => $newCategory->slug,
                'sort_order' => $newCategory->sort_order,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('Liputan Utama', $videoA->fresh()->category_label);
        $this->assertSame('Liputan Utama', $videoB->fresh()->category_label);
        $this->assertSame('Liputan Utama', $videoC->fresh()->category_label);
        $this->assertSame($newCategory->id, $videoC->fresh()->category_id);

        // 4. Ubah kategori secara manual dari Edit Video dengan rename_category_globally=1 -> semua video & kategori ikut terupdate!
        $this->actingAs($admin)
            ->put(route('admin.videos.update', $videoA), [
                'title' => $videoA->title,
                'slug' => $videoA->slug,
                'category_label' => 'Dokumentasi Khusus',
                'rename_category_globally' => '1',
                'embed_url' => $videoA->embed_url,
                'video_date' => '2026-12-20',
                'sort_order' => 1,
                'is_featured' => '0',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.videos.index'));

        $this->assertDatabaseHas('categories', ['id' => $newCategory->id, 'name' => 'Dokumentasi Khusus']);
        $this->assertSame('Dokumentasi Khusus', $videoA->fresh()->category_label);
        $this->assertSame('Dokumentasi Khusus', $videoB->fresh()->category_label);
        $this->assertSame('Dokumentasi Khusus', $videoC->fresh()->category_label);
        $this->assertSame('2026-12-20', $videoA->fresh()->video_date?->format('Y-m-d'));
        $this->assertNotNull($masterCategory);
    }
}
