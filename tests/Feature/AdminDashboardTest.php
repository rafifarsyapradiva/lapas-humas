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
use App\Services\SiteSettingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_renders_gracefully_with_empty_states_when_database_has_zero_content(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard', false);
        $response->assertSee('+ Buat Album Baru', false);
        $response->assertSee('+ Tambah Highlight IG', false);
        $response->assertSee('+ Tambah Video', false);
        $response->assertSee('Belum ada distribusi kategori', false);
        $response->assertSee('Belum ada data tren publikasi', false);
        $response->assertSee('Belum ada data interaksi publik', false);
        $response->assertSee('Belum ada data kunjungan album', false);
        $response->assertSee('Belum ada album dokumentasi', false);
        $response->assertSee('Belum ada konten perlu ditinjau', false);
        $response->assertSee('admin-charts', false);

        $charts = $response->viewData('charts');
        $this->assertFalse($charts['categoryDistribution']['hasData']);
        $this->assertFalse($charts['monthlyTrend']['hasData']);
        $this->assertFalse($charts['engagement']['hasData']);
        $this->assertCount(12, $charts['monthlyTrend']['labels']);
        $this->assertSame(array_fill(0, 12, 0), $charts['monthlyTrend']['albums']);
    }

    public function test_dashboard_computes_accurate_dynamic_metrics_charts_recent_albums_and_attention_reminders(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->create();

        $catPembinaan = Category::factory()->create(['name' => 'Pembinaan', 'slug' => 'pembinaan', 'sort_order' => 1]);
        $catKunjungan = Category::factory()->create(['name' => 'Kunjungan', 'slug' => 'kunjungan', 'sort_order' => 2]);

        // 2 album publik terverifikasi (Nov 2026 & Apr 2026) lengkap dengan metrik views_count Fase 2.
        $albumNov = Album::factory()->for($catPembinaan)->published()->create([
            'title' => 'Pelatihan Batik November',
            'event_date' => '2026-11-18',
            'views_count' => 45,
        ]);
        Photo::factory()->count(4)->for($albumNov)->create();

        $albumApr = Album::factory()->for($catKunjungan)->published()->create([
            'title' => 'Kunjungan Kerja April',
            'event_date' => '2026-04-27',
            'views_count' => 120,
        ]);
        Photo::factory()->count(3)->for($albumApr)->create();

        // 1 album berstatus Draft.
        $albumDraft = Album::factory()->for($catPembinaan)->draft()->create([
            'title' => 'Draft Rapat Internal',
            'event_date' => '2026-12-10',
        ]);
        Photo::factory()->count(2)->for($albumDraft)->create();

        // 1 album berstatus Published TETAPI belum izin publikasi (harus muncul sebagai urgent pending clearance, BUKAN Publik).
        $albumUncleared = Album::factory()->for($catKunjungan)->create([
            'title' => 'Album Menunggu Verifikasi Izin',
            'event_date' => '2026-12-15',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);
        Photo::factory()->count(1)->for($albumUncleared)->create();

        // Highlight Instagram: 2 publik (Nov & Des 2026) dengan klik, 1 draft.
        InstagramHighlight::factory()->published()->create(['posted_at' => '2026-11-20', 'clicks_count' => 14]);
        InstagramHighlight::factory()->published()->create(['posted_at' => '2026-12-05', 'clicks_count' => 9]);
        InstagramHighlight::factory()->draft()->create(['caption' => 'Highlight Draft Menunggu Review', 'posted_at' => '2026-12-11', 'clicks_count' => 0]);

        app(SiteSettingService::class)->setMany([
            'instagram_profile_clicks' => '17',
        ]);

        // Video: 1 publik unggulan (Des 2026), 1 publik biasa (Okt 2026), 1 draft.
        Video::factory()->published()->featured()->create(['created_at' => '2026-12-02 09:00:00']);
        Video::factory()->published()->create(['is_featured' => false, 'created_at' => '2026-10-15 09:00:00']);
        Video::factory()->draft()->create(['title' => 'Video Draft Liputan']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('admin-charts', false);
        $response->assertSee('id="chart-category-distribution"', false);
        $response->assertSee('id="chart-monthly-trend"', false);
        $response->assertSee('id="chart-engagement"', false);
        $response->assertSee('Total Klik Menuju Instagram', false);
        $response->assertSee('Album Paling Banyak Dilihat', false);
        $response->assertSee('Konten Menunggu Checklist Izin Publikasi', false);
        $response->assertSee('Album Menunggu Verifikasi Izin', false);
        $response->assertSee('Highlight Draft Menunggu Review', false);
        $response->assertSee('Video Draft Liputan', false);

        // Verifikasi metrik akurat.
        $metrics = $response->viewData('metrics');
        $this->assertSame(4, $metrics['albums']['total']);
        $this->assertSame(2, $metrics['albums']['published']);
        $this->assertSame(1, $metrics['albums']['draft']);
        $this->assertSame(1, $metrics['albums']['pending_clearance']);

        $this->assertSame(10, $metrics['photos']['total']);
        $this->assertSame(7, $metrics['photos']['published']);
        $this->assertSame(3, $metrics['photos']['unpublished']);

        $this->assertSame(3, $metrics['instagram']['total']);
        $this->assertSame(2, $metrics['instagram']['published']);
        $this->assertSame(1, $metrics['instagram']['draft']);

        $this->assertSame(3, $metrics['videos']['total']);
        $this->assertSame(2, $metrics['videos']['published']);
        $this->assertSame(1, $metrics['videos']['draft']);
        $this->assertSame(1, $metrics['videos']['featured']);

        // Verifikasi metrik analitik interaksi Fase 2.
        $this->assertSame(165, $metrics['engagement']['total_album_views']);
        $this->assertSame(23, $metrics['engagement']['instagram_highlight_clicks']);
        $this->assertSame(17, $metrics['engagement']['instagram_profile_clicks']);
        $this->assertSame(40, $metrics['engagement']['instagram_total_clicks']);

        $topViewedAlbums = $response->viewData('topViewedAlbums');
        $this->assertSame([$albumApr->id, $albumNov->id], $topViewedAlbums->pluck('id')->all());

        $engagementChart = $response->viewData('charts')['engagement'];
        $this->assertTrue($engagementChart['hasData']);
        $this->assertTrue($engagementChart['hasInstagramClicks']);
        $this->assertSame(165, $engagementChart['totalAlbumViews']);
        $this->assertSame(40, $engagementChart['instagramTotalClicks']);

        // Verifikasi Grafik 1: Distribusi Kategori.
        $categoryChart = $response->viewData('charts')['categoryDistribution'];
        $this->assertTrue($categoryChart['hasData']);
        $this->assertSame(['Pembinaan', 'Kunjungan'], $categoryChart['labels']);
        $this->assertSame([2, 2], $categoryChart['albums']);
        $this->assertSame([1, 1], $categoryChart['publishedAlbums']);
        $this->assertSame([6, 4], $categoryChart['photos']);

        // Verifikasi Grafik 2: Tren Bulanan 12 bulan (Jan 2026 - Des 2026).
        $trendChart = $response->viewData('charts')['monthlyTrend'];
        $this->assertTrue($trendChart['hasData']);
        $this->assertCount(12, $trendChart['keys']);

        $aprIdx = array_search('2026-04', $trendChart['keys'], true);
        $octIdx = array_search('2026-10', $trendChart['keys'], true);
        $novIdx = array_search('2026-11', $trendChart['keys'], true);
        $decIdx = array_search('2026-12', $trendChart['keys'], true);

        $this->assertSame(1, $trendChart['albums'][$aprIdx]);
        $this->assertSame(1, $trendChart['albums'][$novIdx]);
        $this->assertSame(0, $trendChart['albums'][$decIdx]); // Draft & uncleared tidak masuk tren publik!

        $this->assertSame(1, $trendChart['instagram'][$novIdx]);
        $this->assertSame(1, $trendChart['instagram'][$decIdx]);

        $this->assertSame(1, $trendChart['videos'][$octIdx]);
        $this->assertSame(1, $trendChart['videos'][$decIdx]);

        // Verifikasi 5 Album Terbaru & prioritas panel Perlu Ditinjau.
        $recentAlbums = $response->viewData('recentAlbums');
        $this->assertSame(
            [$albumUncleared->id, $albumDraft->id, $albumNov->id, $albumApr->id],
            $recentAlbums->pluck('id')->all()
        );

        $attention = $response->viewData('attention');
        $this->assertSame(4, $attention['total_pending']);
        $this->assertSame(3, $attention['total_draft']);
        $this->assertSame(1, $attention['total_pending_clearance']);
        // Item pertama wajib konten yang berstatus Published tapi belum dicentang izin.
        $this->assertTrue($attention['items']->first()['needs_urgent_clearance']);
        $this->assertSame('Album Menunggu Verifikasi Izin', $attention['items']->first()['title']);
    }

    public function test_dashboard_executes_bounded_queries_without_n_plus_one(): void
    {
        $admin = User::factory()->create();
        $categories = Category::factory()->count(5)->create();

        foreach ($categories as $category) {
            $albums = Album::factory()->count(3)->for($category)->published()->create();
            foreach ($albums as $album) {
                Photo::factory()->count(3)->for($album)->create();
            }
        }

        // Warm-up SiteSettingService cache sebelumnya agar hanya query dashboard yang diukur.
        site_setting('site_name');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(
            18,
            $queryCount,
            "Dashboard menjalankan terlalu banyak query ({$queryCount}); periksa potensi N+1 query."
        );
    }
}
