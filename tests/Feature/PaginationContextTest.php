<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_index_pages_render_indonesian_editorial_pagination_and_honor_per_page_allow_list(): void
    {
        $admin = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Pembinaan', 'sort_order' => 1]);

        Album::factory()->count(15)->for($category)->published()->create();
        Category::factory()->count(16)->create();
        InstagramHighlight::factory()->count(14)->published()->create();
        Video::factory()->count(14)->published()->create();

        // 1. Admin Albums: default 12 per page + badge halaman + pagination Indonesia (mempertahankan filter & per_page)
        $albumsPage1 = $this->actingAs($admin)->get(route('admin.albums.index', [
            'status' => 'published',
        ]));
        $albumsPage1->assertOk();
        $albumsPage1->assertSee('Halaman 1 dari 2');
        $albumsPage1->assertSee('Navigasi halaman daftar album admin', false);
        $albumsPage1->assertSee('Sebelumnya');
        $albumsPage1->assertSee('Berikutnya');
        $albumsPage1->assertDontSee('Showing');
        $albumsPage1->assertSee('status=published', false);
        $this->assertSame(12, $albumsPage1->viewData('albums')->perPage());

        // per_page=24 (di dalam allow-list) memuat seluruh 15 album dalam 1 halaman
        $albumsExpanded = $this->actingAs($admin)->get(route('admin.albums.index', [
            'per_page' => 24,
        ]));
        $albumsExpanded->assertOk();
        $this->assertSame(24, $albumsExpanded->viewData('albums')->perPage());
        $this->assertCount(15, $albumsExpanded->viewData('albums')->items());

        // per_page ilegal (999) jatuh kembali ke default 12
        $albumsInvalidPerPage = $this->actingAs($admin)->get(route('admin.albums.index', [
            'per_page' => 999,
        ]));
        $albumsInvalidPerPage->assertOk();
        $this->assertSame(12, $albumsInvalidPerPage->viewData('albums')->perPage());

        // 2. Admin Categories: default 15 per page + allow-list [15, 30, 50]
        $categoriesPage1 = $this->actingAs($admin)->get(route('admin.categories.index'));
        $categoriesPage1->assertOk();
        $categoriesPage1->assertSee('Halaman 1 dari 2');
        $categoriesPage1->assertSee('Navigasi halaman daftar kategori admin', false);
        $categoriesPage1->assertDontSee('Showing');

        $categoriesExpanded = $this->actingAs($admin)->get(route('admin.categories.index', [
            'per_page' => 30,
        ]));
        $categoriesExpanded->assertOk();
        $this->assertSame(30, $categoriesExpanded->viewData('categories')->perPage());
        $this->assertCount(17, $categoriesExpanded->viewData('categories')->items());

        // 3. Admin Instagram: default 12 per page + pagination editorial Indonesia
        $igPage1 = $this->actingAs($admin)->get(route('admin.instagram.index', [
            'per_page' => 'invalid',
        ]));
        $igPage1->assertOk();
        $igPage1->assertSee('Halaman 1 dari 2');
        $igPage1->assertSee('Navigasi halaman daftar highlight Instagram admin', false);
        $this->assertSame(12, $igPage1->viewData('highlights')->perPage());

        // 4. Admin Videos: default 12 per page + query string per_page terjaga
        $videoPage1 = $this->actingAs($admin)->get(route('admin.videos.index'));
        $videoPage1->assertOk();
        $videoPage1->assertSee('Halaman 1 dari 2');
        $videoPage1->assertSee('Navigasi halaman daftar video admin', false);
        $this->assertSame(12, $videoPage1->viewData('videos')->perPage());
    }

    public function test_landing_page_and_albums_endpoint_support_pagination_metadata_and_validation(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $catA = Category::factory()->create(['name' => 'Kerohanian', 'slug' => 'kerohanian', 'sort_order' => 1]);
        $catB = Category::factory()->create(['name' => 'Kesehatan', 'slug' => 'kesehatan', 'sort_order' => 2]);

        for ($i = 1; $i <= 8; $i++) {
            $day = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Album::factory()->published()->create([
                'category_id' => $catA->id,
                'title' => "Album Kerohanian Ke-{$i}",
                'slug' => "album-kerohanian-{$i}",
                'event_date' => "2026-11-{$day}",
            ]);
        }

        Album::factory()->published()->create([
            'category_id' => $catB->id,
            'title' => 'Album Kesehatan Tunggal',
            'slug' => 'album-kesehatan-tunggal',
            'event_date' => '2026-10-01',
        ]);

        // 1. GET / merender konteks pagination editorial untuk album (9 album => 2 halaman)
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Navigasi halaman album dokumentasi beranda', false);
        $home->assertSee('initialPagination', false);
        $home->assertSee('Album Kerohanian Ke-8');
        $home->assertSee('Album Kerohanian Ke-3');
        $home->assertDontSee('Album Kerohanian Ke-2');

        // 2. Endpoint JSON /beranda/albums?page=2 mengembalikan sisa 3 album dengan metadata akurat
        $page2 = $this->getJson('/beranda/albums?page=2');
        $page2->assertOk()
            ->assertJsonPath('active_category', 'all')
            ->assertJsonPath('total_in_category', 9)
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.per_page', 6)
            ->assertJsonPath('pagination.total', 9)
            ->assertJsonPath('pagination.from', 7)
            ->assertJsonPath('pagination.to', 9)
            ->assertJsonPath('pagination.has_pages', true)
            ->assertJsonPath('pagination.has_prev', true)
            ->assertJsonPath('pagination.has_more', false)
            ->assertJsonCount(3, 'albums');

        // 3. Filter kategori + page=2
        $catPage2 = $this->getJson('/beranda/albums?kategori=kerohanian&page=2');
        $catPage2->assertOk()
            ->assertJsonPath('active_category', 'kerohanian')
            ->assertJsonPath('total_in_category', 8)
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.from', 7)
            ->assertJsonPath('pagination.to', 8)
            ->assertJsonCount(2, 'albums')
            ->assertJsonPath('albums.0.slug', 'album-kerohanian-2')
            ->assertJsonPath('albums.1.slug', 'album-kerohanian-1');

        // 4. Nomor halaman melebihi last_page otomatis di-clamp ke halaman terakhir yang valid
        $clamped = $this->getJson('/beranda/albums?kategori=kerohanian&page=99');
        $clamped->assertOk()
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonCount(2, 'albums');

        // 5. Parameter page tidak valid ditolak 422
        $this->getJson('/beranda/albums?page=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['page']);

        $this->getJson('/beranda/albums?page=abc')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['page']);
    }

    public function test_out_of_range_page_shows_helpful_recovery_state_on_admin_and_public_archives(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $admin = User::factory()->create();
        $category = Category::factory()->create();

        Album::factory()->count(14)->for($category)->published()->create();
        Category::factory()->count(16)->create();
        InstagramHighlight::factory()->count(14)->published()->create();
        Video::factory()->count(14)->published()->create();

        // Admin index out-of-range
        foreach ([
            route('admin.albums.index', ['page' => 99]),
            route('admin.categories.index', ['page' => 99]),
            route('admin.instagram.index', ['page' => 99]),
            route('admin.videos.index', ['page' => 99]),
        ] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('Halaman tidak ditemukan')
                ->assertSee('Kembali ke Halaman Terakhir')
                ->assertDontSee('Menampilkan – dari', false);
        }

        // Public archive out-of-range
        foreach ([
            route('gallery.index', ['page' => 99]),
            route('instagram.index', ['page' => 99]),
            route('video.index', ['page' => 99]),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Halaman tidak ditemukan')
                ->assertSee('Kembali ke Halaman Terakhir')
                ->assertDontSee('Menampilkan – dari', false);
        }
    }
}
