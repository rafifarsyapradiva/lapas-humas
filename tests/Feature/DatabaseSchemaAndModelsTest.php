<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Photo;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Video;
use App\Services\SiteSettingService;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_seven_core_tables_and_required_columns_exist(): void
    {
        $expectedColumns = [
            'users' => ['id', 'name', 'email', 'password', 'remember_token', 'created_at', 'updated_at'],
            'categories' => ['id', 'name', 'slug', 'description', 'sort_order', 'created_at', 'updated_at'],
            'albums' => [
                'id', 'category_id', 'title', 'slug', 'event_date', 'description', 'photographer',
                'cover_photo_path', 'status', 'is_cleared_for_public', 'views_count', 'created_at', 'updated_at',
            ],
            'photos' => ['id', 'album_id', 'thumb_path', 'large_path', 'caption', 'alt_text', 'sort_order', 'created_at', 'updated_at'],
            'instagram_highlights' => [
                'id', 'post_url', 'post_type', 'caption', 'thumbnail_path', 'posted_at',
                'sort_order', 'status', 'is_cleared_for_public', 'clicks_count', 'created_at', 'updated_at',
            ],
            'videos' => [
                'id', 'title', 'slug', 'category_id', 'category_label', 'embed_url', 'video_path', 'thumbnail_path',
                'video_date', 'synopsis', 'is_featured', 'status', 'is_cleared_for_public', 'sort_order', 'created_at', 'updated_at',
            ],
            'site_settings' => ['id', 'key', 'value', 'group', 'created_at', 'updated_at'],
        ];

        foreach ($expectedColumns as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Tabel [{$table}] wajib tersedia.");
            $this->assertTrue(
                Schema::hasColumns($table, $columns),
                sprintf('Tabel [%s] kekurangan kolom wajib.', $table)
            );
        }
    }

    public function test_foreign_keys_enforce_restrict_on_category_and_cascade_on_album_photos(): void
    {
        $category = Category::factory()->create();
        $album = Album::factory()->for($category)->create();
        $photos = Photo::factory()->count(3)->for($album)->create();

        // Kategori yang masih digunakan album wajib ditolak saat dihapus di level DB.
        $this->expectException(QueryException::class);
        try {
            $category->delete();
        } finally {
            $this->assertDatabaseHas('categories', ['id' => $category->id]);

            // Menghapus album wajib menghapus seluruh foto miliknya via CASCADE.
            $album->delete();
            $this->assertDatabaseMissing('albums', ['id' => $album->id]);
            foreach ($photos as $photo) {
                $this->assertDatabaseMissing('photos', ['id' => $photo->id]);
            }

            // Setelah tidak dipakai album, kategori aman dihapus.
            $category->delete();
            $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        }
    }

    public function test_scope_published_enforces_both_published_status_and_public_clearance(): void
    {
        $category = Category::factory()->create();

        // Album: hanya yang status=published DAN is_cleared_for_public=true yang lolos.
        $publicAlbum = Album::factory()->for($category)->published()->create();
        Album::factory()->for($category)->create([
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);
        Album::factory()->for($category)->create([
            'status' => PublishStatus::Draft,
            'is_cleared_for_public' => true,
        ]);

        $this->assertSame([$publicAlbum->id], Album::published()->pluck('id')->all());
        $this->assertTrue($publicAlbum->isPublished());

        // InstagramHighlight: pola pengaman identik.
        $publicHighlight = InstagramHighlight::factory()->published()->create();
        InstagramHighlight::factory()->create([
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);
        InstagramHighlight::factory()->draft()->create();

        $this->assertSame([$publicHighlight->id], InstagramHighlight::published()->pluck('id')->all());
        $this->assertTrue($publicHighlight->isPublished());

        // Video: pola pengaman identik + scopeFeatured.
        $featuredVideo = Video::factory()->published()->featured()->create();
        $regularVideo = Video::factory()->published()->create(['is_featured' => false]);
        Video::factory()->create([
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
            'is_featured' => true,
        ]);

        $this->assertEqualsCanonicalizing(
            [$featuredVideo->id, $regularVideo->id],
            Video::published()->pluck('id')->all()
        );
        $this->assertSame([$featuredVideo->id], Video::published()->featured()->pluck('id')->all());
    }

    public function test_model_scopes_ordering_and_accessors_work_without_n_plus_one(): void
    {
        $categoryA = Category::factory()->create(['slug' => 'pembinaan', 'sort_order' => 2]);
        $categoryB = Category::factory()->create(['slug' => 'kunjungan', 'sort_order' => 1]);

        $this->assertSame(
            [$categoryB->id, $categoryA->id],
            Category::ordered()->pluck('id')->all()
        );

        $olderAlbum = Album::factory()->for($categoryA)->published()->create([
            'event_date' => '2026-06-01',
            'cover_photo_path' => null,
        ]);
        $newerAlbum = Album::factory()->for($categoryA)->published()->create([
            'event_date' => '2026-12-01',
            'cover_photo_path' => 'albums/thumb/cover.webp',
        ]);

        $photo2 = Photo::factory()->for($olderAlbum)->create([
            'thumb_path' => 'albums/thumb/p2.webp',
            'large_path' => 'albums/large/p2.webp',
            'sort_order' => 2,
        ]);
        $photo1 = Photo::factory()->for($olderAlbum)->create([
            'thumb_path' => 'albums/thumb/p1.webp',
            'large_path' => 'albums/large/p1.webp',
            'caption' => 'Caption foto pertama',
            'alt_text' => null,
            'sort_order' => 1,
        ]);

        $this->assertSame(
            [$newerAlbum->id, $olderAlbum->id],
            Album::published()->ordered()->pluck('id')->all()
        );
        $this->assertSame(
            [$photo1->id, $photo2->id],
            $olderAlbum->photos()->pluck('id')->all()
        );
        $this->assertSame(2, Photo::fromPublishedAlbum()->count());

        // Uji accessor cover_url tanpa memicu query lazy-load ketika relasi photos tidak di-load.
        $freshOlder = Album::query()->findOrFail($olderAlbum->id);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->assertNull($freshOlder->cover_url);
        $this->assertCount(0, DB::getQueryLog(), 'cover_url tidak boleh memicu lazy query N+1.');
        DB::disableQueryLog();

        // Ketika relasi photos di-eager-load, cover_url memakai foto pertama secara aman.
        $eagerOlder = Album::query()->with('photos')->findOrFail($olderAlbum->id);
        $this->assertStringEndsWith('/storage/albums/thumb/p1.webp', (string) $eagerOlder->cover_url);
        $this->assertStringEndsWith('/storage/albums/thumb/cover.webp', (string) $newerAlbum->cover_url);
        $this->assertStringEndsWith('/storage/albums/large/p1.webp', (string) $photo1->large_url);
        $this->assertSame('Caption foto pertama', $photo1->effective_alt_text);
    }

    public function test_video_embed_src_normalizes_whitelisted_urls_and_rejects_unsafe_sources(): void
    {
        $ytWatch = Video::factory()->make([
            'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'thumbnail_path' => null,
        ]);
        $this->assertSame('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?rel=0', $ytWatch->embed_src);
        $this->assertSame('https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg', $ytWatch->thumbnail_url);

        $ytShort = Video::factory()->make(['embed_url' => 'https://youtu.be/ysz5S6PUM-U']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/ysz5S6PUM-U?rel=0', $ytShort->embed_src);

        $ytShorts = Video::factory()->make(['embed_url' => 'https://www.youtube.com/shorts/jNQXAC9IVRw']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/jNQXAC9IVRw?rel=0', $ytShorts->embed_src);

        $vimeo = Video::factory()->make(['embed_url' => 'https://vimeo.com/76979871']);
        $this->assertSame('https://player.vimeo.com/video/76979871', $vimeo->embed_src);

        $instagram = Video::factory()->make([
            'embed_url' => 'https://www.instagram.com/reel/DgcPzWSRdSU/',
            'thumbnail_path' => null,
        ]);
        $this->assertSame('https://www.instagram.com/reel/DgcPzWSRdSU/embed/', $instagram->embed_src);
        $this->assertSame('https://www.instagram.com/reel/DgcPzWSRdSU/embed/', $instagram->autoplay_embed_src);
        $this->assertSame('instagram', $instagram->provider);
        $this->assertSame('Instagram', $instagram->provider_label);
        $this->assertSame('https://www.instagram.com/reel/DgcPzWSRdSU/', $instagram->external_url);
        $this->assertNull($instagram->thumbnail_url);

        // Domain asing & payload XSS wajib ditolak (fail-closed -> null).
        $xssVideo = Video::factory()->make(['embed_url' => 'javascript:alert(1)']);
        $untrustedVideo = Video::factory()->make(['embed_url' => 'https://evil.example.com/embed/12345']);
        $spoofedVideo = Video::factory()->make(['embed_url' => 'https://youtube.com.evil.test/watch?v=aqz-KE-bpKQ']);

        $this->assertNull($xssVideo->embed_src);
        $this->assertNull($untrustedVideo->embed_src);
        $this->assertNull($spoofedVideo->embed_src);
    }

    public function test_site_setting_service_caches_zero_sql_on_warm_hit_preserves_group_and_invalidates(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $service = app(SiteSettingService::class);
        $service->clearCache();

        // Warm-up cache (1 query DB).
        $this->assertSame('@lapasperempuansemarang', $service->get('instagram_handle'));
        $this->assertSame('@lapasperempuansemarang', site_setting('instagram_handle'));

        // Simulasikan request baru (reset memoization per-request, cache aplikasi tetap hangat).
        $freshInstance = new SiteSettingService;
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->assertSame('auto', $freshInstance->get('stats_mode'));
        $this->assertArrayHasKey('hero_title', $freshInstance->getGroup('hero'));
        $this->assertCount(count(SiteSettingSeeder::defaults()), $freshInstance->allCached());
        $this->assertCount(0, DB::getQueryLog(), 'Warm cache SiteSettingService wajib menghasilkan 0 query SQL.');
        DB::disableQueryLog();

        // Pembaruan parsial tanpa parameter group wajib mempertahankan group eksisting ('hero').
        $service->setMany(['hero_title' => 'Judul Hero Terbaru']);
        $this->assertSame('Judul Hero Terbaru', $service->get('hero_title'));
        $this->assertDatabaseHas('site_settings', [
            'key' => 'hero_title',
            'value' => 'Judul Hero Terbaru',
            'group' => 'hero',
        ]);

        // Atomic increment untuk metrik klik profil Instagram.
        $this->assertSame(1, $service->increment('instagram_profile_clicks'));
        $this->assertSame(2, $service->increment('instagram_profile_clicks'));
        $this->assertSame('2', $service->get('instagram_profile_clicks'));

        // Mutasi langsung melalui Eloquent wajib otomatis membersihkan cache.
        SiteSetting::query()->where('key', 'stats_mode')->firstOrFail()->update(['value' => 'manual']);
        $this->assertSame('manual', $service->get('stats_mode'));
    }

    public function test_database_seeder_is_idempotent_and_preserves_custom_admin_and_settings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->count());
        $this->assertSame(count(CategorySeeder::defaults()), Category::query()->count());
        $this->assertSame(count(SiteSettingSeeder::defaults()), SiteSetting::query()->count());
        $this->assertSame(0, Album::query()->count(), 'DatabaseSeeder tidak boleh memanggil DemoContentSeeder.');
        $this->assertSame(0, InstagramHighlight::query()->count());
        $this->assertSame(0, Video::query()->count());

        // Ubah password admin & 1 pengaturan untuk membuktikan re-seed tidak menimpa data produksi.
        $admin = User::query()->where('email', AdminUserSeeder::DEFAULT_EMAIL)->firstOrFail();
        $admin->update(['password' => 'PasswordBaru#999']);
        app(SiteSettingService::class)->setMany(['hero_title' => 'Judul Kustom Admin']);

        // Jalankan ulang DatabaseSeeder.
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->count());
        $this->assertSame(4, Category::query()->count());
        $this->assertSame(count(SiteSettingSeeder::defaults()), SiteSetting::query()->count());
        $this->assertTrue(Hash::check('PasswordBaru#999', (string) $admin->fresh()->password));
        $this->assertSame('Judul Kustom Admin', site_setting('hero_title'));
    }

    public function test_demo_content_seeder_runs_independently_and_generates_valid_webp_assets(): void
    {
        Storage::fake('public');

        $this->seed(DemoContentSeeder::class);
        // Jalankan dua kali untuk membuktikan idempotensi.
        $this->seed(DemoContentSeeder::class);

        $this->assertSame(count(CategorySeeder::defaults()), Category::query()->count());
        $this->assertSame(14, Album::published()->count());
        $this->assertSame(15, Album::query()->count());
        $this->assertGreaterThanOrEqual(15, Photo::fromPublishedAlbum()->count());
        $this->assertSame(15, InstagramHighlight::published()->count());
        $this->assertSame(15, Video::published()->count());
        $this->assertSame(1, Video::published()->featured()->count());

        $samplePhoto = Photo::fromPublishedAlbum()->firstOrFail();
        Storage::disk('public')->assertExists($samplePhoto->thumb_path);
        Storage::disk('public')->assertExists($samplePhoto->large_path);

        $thumbBinary = Storage::disk('public')->get($samplePhoto->thumb_path);
        $this->assertStringStartsWith('RIFF', $thumbBinary);
        $this->assertSame('WEBP', substr($thumbBinary, 8, 4));

        $sampleHighlight = InstagramHighlight::published()->firstOrFail();
        Storage::disk('public')->assertExists($sampleHighlight->thumbnail_path);
        $this->assertContains($sampleHighlight->post_type, InstagramPostType::cases());

        $featuredVideo = Video::published()->featured()->firstOrFail();
        Storage::disk('public')->assertExists((string) $featuredVideo->thumbnail_path);
        $this->assertNotNull($featuredVideo->embed_src);
    }
}
