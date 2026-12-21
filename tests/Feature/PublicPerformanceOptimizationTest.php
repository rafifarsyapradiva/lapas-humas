<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Photo;
use App\Models\Video;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicPerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_routes_use_isolated_public_assets_optimized_logo_and_zero_initial_embeds(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create(['name' => 'Pembinaan', 'slug' => 'pembinaan']);
        $album = Album::factory()->for($category)->published()->create([
            'title' => 'Album Uji Performa',
            'slug' => 'album-uji-performa',
            'cover_photo_path' => 'albums/thumb/perf-cover.webp',
        ]);
        Photo::factory()->for($album)->count(2)->create();
        InstagramHighlight::factory()->published()->create(['thumbnail_path' => 'instagram/perf.webp']);
        Video::factory()->published()->featured()->create(['thumbnail_path' => 'videos/perf.webp']);

        $routes = [
            route('home') => ['expectJs' => 'public-home', 'forbidJs' => ['public-landing', 'public-gallery', 'admin-']],
            route('gallery.index') => ['expectJs' => 'public-', 'forbidJs' => ['public-home', 'public-landing', 'public-gallery', 'public-instagram', 'public-video', 'admin-']],
            route('gallery.show', ['slug' => $album->slug]) => ['expectJs' => 'public-gallery', 'forbidJs' => ['public-home', 'public-landing', 'public-instagram', 'public-video', 'admin-']],
            route('instagram.index') => ['expectJs' => 'public-instagram', 'forbidJs' => ['public-home', 'public-landing', 'public-gallery', 'public-video', 'admin-']],
            route('video.index') => ['expectJs' => 'public-video', 'forbidJs' => ['public-home', 'public-landing', 'public-gallery', 'public-instagram', 'admin-']],
            route('about.index') => ['expectJs' => 'public-', 'forbidJs' => ['public-home', 'public-landing', 'public-gallery', 'public-instagram', 'public-video', 'admin-']],
        ];

        foreach ($routes as $url => $rules) {
            $response = $this->get($url);
            $response->assertOk();

            $html = (string) $response->getContent();

            // Wajib memuat logo WebP ringan & favicon kecil (bukan PNG 757 KB di publik)
            $response->assertSee('logo-lapas-perempuan.webp', false);
            $response->assertSee('favicon-64.png', false);

            // Non-render-blocking Google Fonts (media="print" + preload) tanpa bobot 800
            $response->assertSee('id="public-google-fonts"', false);
            $response->assertDontSee('0,800', false);

            // Nol iframe / video embed awal
            $response->assertDontSee('<iframe', false);
            $response->assertDontSee('<video', false);

            // Aset per halaman terisolasi dari GSAP/public-landing & skrip admin
            $this->assertStringContainsString($rules['expectJs'], $html, "Route {$url} harus memuat {$rules['expectJs']}.");
            foreach ($rules['forbidJs'] as $forbidden) {
                $this->assertStringNotContainsString($forbidden, $html, "Route {$url} tidak boleh memuat {$forbidden}.");
            }
        }
    }

    public function test_public_cache_serves_warm_requests_with_zero_sql_and_invalidates_on_mutations(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $category = Category::factory()->create(['name' => 'Pembinaan', 'slug' => 'pembinaan']);
        $album = Album::factory()->for($category)->published()->create([
            'title' => 'Album Sebelum Pembaruan',
            'slug' => 'album-cache-test',
        ]);
        Photo::factory()->for($album)->count(2)->create();
        InstagramHighlight::factory()->published()->create(['caption' => 'Caption IG Awal']);
        Video::factory()->published()->featured()->create(['title' => 'Video Awal']);

        // Warm caches
        $this->get('/')->assertOk()->assertSee('Album Sebelum Pembaruan');
        $this->get('/galeri/album-cache-test')->assertOk()->assertSee('Album Sebelum Pembaruan');

        // Warm request ke / wajib mengeksekusi 0 query SQL
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $warmHomeQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(0, $warmHomeQueries, 'Warm GET / seharusnya mengeksekusi 0 query SQL.');

        // Mutasi lewat model (seperti yang dilakukan panel admin) wajib langsung meng-invalidate cache publik
        $album->update(['title' => 'Album Setelah Diperbarui Admin']);
        $this->get('/')->assertOk()->assertSee('Album Setelah Diperbarui Admin')->assertDontSee('Album Sebelum Pembaruan');
        $this->get('/galeri/album-cache-test')->assertOk()->assertSee('Album Setelah Diperbarui Admin');

        // Kategori baru langsung terlihat tanpa cache basi
        Category::factory()->create(['name' => 'Karya Baru', 'slug' => 'karya-baru']);
        $this->get('/')->assertOk()->assertSee('Karya Baru');
    }
}
