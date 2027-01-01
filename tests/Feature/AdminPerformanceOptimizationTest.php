<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Photo;
use App\Models\User;
use App\Models\Video;
use App\Services\AdminDashboardService;
use App\Services\AlbumPhotoService;
use App\Services\PublicLandingService;
use App\Services\SiteSettingService;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminPerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_load_isolated_admin_assets_lightweight_logo_and_non_blocking_fonts(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();

        // 1. Login page
        $login = $this->get(route('admin.login'));
        $login->assertOk();
        $login->assertSee('favicon-admin.png', false);
        $login->assertSee('logo-lapas-perempuan-admin.webp', false);
        $login->assertSee('media="print"', false);
        $login->assertDontSee('admin-charts', false);
        $login->assertDontSee('admin-album-photos', false);
        $login->assertDontSee('admin-media-forms', false);

        // 2. Categories index (no charts, no media-forms, no album-photos)
        $categories = $this->actingAs($admin)->get(route('admin.categories.index'));
        $categories->assertOk();
        $categories->assertSee('favicon-admin.png', false);
        $categories->assertSee('logo-lapas-perempuan-admin.webp', false);
        $categories->assertSee('media="print"', false);
        $categories->assertDontSee('admin-charts', false);
        $categories->assertDontSee('admin-album-photos', false);
        $categories->assertDontSee('admin-media-forms', false);

        // 3. Dashboard loads admin-charts only
        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('admin-charts', false);
        $dashboard->assertDontSee('admin-album-photos', false);
        $dashboard->assertDontSee('admin-media-forms', false);
    }

    public function test_admin_dashboard_caches_queries_and_invalidates_automatically_on_mutations(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Pembinaan']);
        $album = Album::factory()->for($category)->published()->create([
            'title' => 'Album Pertama',
            'views_count' => 10,
        ]);
        Photo::factory()->count(3)->for($album)->create();

        // Prime cache
        $first = $this->actingAs($admin)->get(route('admin.dashboard'));
        $first->assertOk();
        $this->assertSame(1, $first->viewData('metrics')['albums']['total']);
        $this->assertTrue(Cache::has(AdminDashboardService::CACHE_KEY));

        // Second request should serve dashboard aggregations from cache (0 DB aggregation queries)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $second = $this->actingAs($admin)->get(route('admin.dashboard'));
        $warmQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $second->assertOk();
        $this->assertSame(1, $second->viewData('metrics')['albums']['total']);
        $this->assertLessThanOrEqual(
            2,
            count($warmQueries),
            'Dashboard hangat seharusnya tidak menjalankan ulang query agregasi (ditemukan '.count($warmQueries).' query).'
        );

        // Mutasi Album wajib mengosongkan cache dashboard DAN cache stats publik
        Cache::put(PublicLandingService::STATS_CACHE_KEY, ['albums' => 1, 'news' => 3, 'videos' => 0], 300);
        Album::factory()->for($category)->draft()->create(['title' => 'Album Draft Baru']);

        $this->assertFalse(Cache::has(AdminDashboardService::CACHE_KEY));
        $this->assertFalse(Cache::has(PublicLandingService::STATS_CACHE_KEY));

        // Dashboard langsung mencerminkan data terbaru
        $third = $this->actingAs($admin)->get(route('admin.dashboard'));
        $third->assertOk();
        $this->assertSame(2, $third->viewData('metrics')['albums']['total']);
        $this->assertSame(1, $third->viewData('metrics')['albums']['draft']);

        // Mutasi Instagram & Video juga mengosongkan cache dashboard DAN cache stats publik
        Cache::put(PublicLandingService::STATS_CACHE_KEY, ['albums' => 1, 'news' => 3, 'videos' => 0], 300);
        InstagramHighlight::factory()->published()->create();
        $this->assertFalse(Cache::has(AdminDashboardService::CACHE_KEY));
        $this->assertFalse(Cache::has(PublicLandingService::STATS_CACHE_KEY));

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertTrue(Cache::has(AdminDashboardService::CACHE_KEY));

        Video::factory()->published()->create();
        $this->assertFalse(Cache::has(AdminDashboardService::CACHE_KEY));
    }

    public function test_lookup_caches_and_batched_photo_reorder_reduce_database_round_trips(): void
    {
        $cat = Category::factory()->create(['name' => 'Kunjungan']);
        $this->assertCount(1, Category::cachedOptions());
        $this->assertTrue(Cache::has(Category::OPTIONS_CACHE_KEY));

        // Creating a new category automatically invalidates cached options
        Category::factory()->create(['name' => 'Pembinaan']);
        $this->assertFalse(Cache::has(Category::OPTIONS_CACHE_KEY));
        $this->assertCount(2, Category::cachedOptions());

        // Video category labels cache & invalidation
        Video::factory()->create(['category_label' => 'Dokumenter']);
        $this->assertSame(['Dokumenter'], Video::cachedCategoryLabels()->all());
        $this->assertTrue(Cache::has(Video::CATEGORY_LABELS_CACHE_KEY));

        Video::factory()->create(['category_label' => 'Profil']);
        $this->assertFalse(Cache::has(Video::CATEGORY_LABELS_CACHE_KEY));
        $this->assertSame(['Dokumenter', 'Profil'], Video::cachedCategoryLabels()->all());

        // Batched reorder executes 1 UPDATE statement instead of N updates
        $album = Album::factory()->for($cat)->create();
        $photos = Photo::factory()->count(8)->for($album)->create();
        $reversedIds = $photos->pluck('id')->reverse()->values()->all();

        DB::flushQueryLog();
        DB::enableQueryLog();

        app(AlbumPhotoService::class)->reorderPhotos($album, $reversedIds);

        $updateQueries = array_filter(
            DB::getQueryLog(),
            static fn (array $entry): bool => stripos($entry['query'], 'update photos') !== false
        );
        DB::disableQueryLog();

        $this->assertCount(1, $updateQueries, 'Reorder foto wajib dieksekusi dalam 1 batched SQL UPDATE.');
        $this->assertSame($reversedIds, $album->photos()->pluck('id')->all());
    }

    public function test_admin_media_tables_render_explicit_dimensions_decoding_async_and_lazy_grid_templates(): void
    {
        $admin = User::factory()->create();
        $category = Category::factory()->create();

        Album::factory()->for($category)->published()->create([
            'cover_photo_path' => 'demo/albums/thumb/sample.webp',
        ]);
        InstagramHighlight::factory()->published()->create([
            'thumbnail_path' => 'instagram/sample.webp',
        ]);
        Video::factory()->published()->create([
            'thumbnail_path' => 'videos/sample.webp',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => true,
        ]);

        $albumsResp = $this->actingAs($admin)->get(route('admin.albums.index'));
        $albumsResp->assertOk();
        $albumsResp->assertSee('width="76"', false);
        $albumsResp->assertSee('height="57"', false);
        $albumsResp->assertSee('decoding="async"', false);

        $igResp = $this->actingAs($admin)->get(route('admin.instagram.index'));
        $igResp->assertOk();
        $igResp->assertSee('width="56"', false);
        $igResp->assertSee('height="70"', false);
        $igResp->assertSee('decoding="async"', false);
        $igResp->assertSee('<template x-if="viewMode === \'grid\'">', false);

        $videoResp = $this->actingAs($admin)->get(route('admin.videos.index'));
        $videoResp->assertOk();
        $videoResp->assertSee('width="56"', false);
        $videoResp->assertSee('height="100"', false);
        $videoResp->assertSee('decoding="async"', false);
        $videoResp->assertSee('<template x-if="viewMode === \'grid\'">', false);
    }

    public function test_site_setting_update_invalidates_both_settings_and_dashboard_caches(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertTrue(Cache::has(AdminDashboardService::CACHE_KEY));

        app(SiteSettingService::class)->setMany([
            'instagram_profile_clicks' => '25',
        ]);

        $this->assertFalse(Cache::has(AdminDashboardService::CACHE_KEY));
        $refreshed = $this->actingAs($admin)->get(route('admin.dashboard'));
        $refreshed->assertOk();
        $this->assertSame(25, $refreshed->viewData('metrics')['engagement']['instagram_profile_clicks']);
    }
}
