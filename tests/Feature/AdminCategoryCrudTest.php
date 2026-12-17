<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_all_category_routes(): void
    {
        $category = Category::factory()->create();

        $this->get(route('admin.categories.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.categories.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.categories.store'), [])->assertRedirect(route('admin.login'));
        $this->get(route('admin.categories.edit', $category))->assertRedirect(route('admin.login'));
        $this->put(route('admin.categories.update', $category), [])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.login'));
    }

    public function test_category_index_supports_ordering_search_pagination_and_avoids_n_plus_one(): void
    {
        $admin = User::factory()->create();

        $catFirst = Category::factory()->create([
            'name' => 'Pembinaan Kemandirian',
            'slug' => 'pembinaan-kemandirian',
            'sort_order' => 1,
        ]);
        $catSecond = Category::factory()->create([
            'name' => 'Kunjungan Kerja',
            'slug' => 'kunjungan-kerja',
            'sort_order' => 2,
        ]);

        Album::factory()->count(3)->for($catFirst)->create();
        Album::factory()->count(1)->for($catSecond)->create();

        // Warm-up site settings agar pengukuran query murni untuk halaman index kategori.
        site_setting('site_name');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($admin)->get(route('admin.categories.index'));

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();
        $response->assertSeeInOrder(['Pembinaan Kemandirian', 'Kunjungan Kerja']);
        $response->assertSee('3 album', false);
        $response->assertSee('1 album', false);
        $this->assertLessThanOrEqual(6, $queryCount, "Terlalu banyak query ({$queryCount}) pada index kategori.");

        // Uji pencarian nama kategori.
        $searchResponse = $this->actingAs($admin)
            ->get(route('admin.categories.index', ['search' => 'Kunjungan']));

        $searchResponse->assertOk();
        $searchResponse->assertSee('Kunjungan Kerja');
        $searchResponse->assertDontSee('Pembinaan Kemandirian');

        // Uji pagination (> 15 item).
        Category::factory()->count(16)->create();
        $page2 = $this->actingAs($admin)->get(route('admin.categories.index', ['page' => 2]));
        $page2->assertOk();
        $this->assertSame(2, $page2->viewData('categories')->currentPage());
    }

    public function test_admin_can_create_category_with_auto_generated_unique_slug_and_validate_custom_slug(): void
    {
        $admin = User::factory()->create();

        // Buat pertama tanpa mengisi slug -> otomatis jadi "pembinaan-khusus".
        $first = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Pembinaan Khusus',
            'slug' => '',
            'description' => 'Program pelatihan keterampilan terpadu.',
            'sort_order' => 3,
        ]);

        $first->assertRedirect(route('admin.categories.index'));
        $first->assertSessionHas('success');
        $this->assertDatabaseHas('categories', [
            'name' => 'Pembinaan Khusus',
            'slug' => 'pembinaan-khusus',
            'sort_order' => 3,
        ]);

        // Buat kedua dengan nama sama dan slug kosong -> otomatis dedup jadi "pembinaan-khusus-2".
        $second = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Pembinaan Khusus',
            'slug' => '',
            'sort_order' => 4,
        ]);

        $second->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', [
            'slug' => 'pembinaan-khusus-2',
            'sort_order' => 4,
        ]);

        // Input slug manual yang sudah dipakai wajib ditolak validasi unik.
        $duplicate = $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Kategori Duplikat',
                'slug' => 'pembinaan-khusus',
                'sort_order' => 5,
            ]);

        $duplicate->assertRedirect(route('admin.categories.create'));
        $duplicate->assertSessionHasErrors('slug');
    }

    public function test_admin_can_update_category_preserving_own_slug_and_rejecting_conflicts(): void
    {
        $admin = User::factory()->create();

        $catA = Category::factory()->create(['name' => 'Hari Besar', 'slug' => 'hari-besar', 'sort_order' => 1]);
        $catB = Category::factory()->create(['name' => 'Kesenian', 'slug' => 'kesenian', 'sort_order' => 2]);

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $catA))
            ->assertOk()
            ->assertSee('Hari Besar');

        // Update dengan slug sendiri tetap valid.
        $this->actingAs($admin)
            ->put(route('admin.categories.update', $catA), [
                'name' => 'Hari Besar Nasional',
                'slug' => 'hari-besar',
                'description' => 'Upacara dan peringatan hari besar.',
                'sort_order' => 10,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $catA->id,
            'name' => 'Hari Besar Nasional',
            'slug' => 'hari-besar',
            'sort_order' => 10,
        ]);

        // Update memakai slug milik kategori lain wajib ditolak.
        $this->actingAs($admin)
            ->from(route('admin.categories.edit', $catA))
            ->put(route('admin.categories.update', $catA), [
                'name' => 'Hari Besar Nasional',
                'slug' => $catB->slug,
                'sort_order' => 10,
            ])
            ->assertRedirect(route('admin.categories.edit', $catA))
            ->assertSessionHasErrors('slug');
    }

    public function test_category_with_albums_cannot_be_deleted_and_empty_category_can_be_deleted(): void
    {
        $admin = User::factory()->create();

        $usedCategory = Category::factory()->create(['name' => 'Pembinaan']);
        Album::factory()->count(2)->for($usedCategory)->create();

        $emptyCategory = Category::factory()->create(['name' => 'Sementara']);

        // Penghapusan kategori yang masih dipakai album wajib dicegah dengan peringatan jelas.
        $blocked = $this->actingAs($admin)->delete(route('admin.categories.destroy', $usedCategory));

        $blocked->assertRedirect(route('admin.categories.index'));
        $blocked->assertSessionHas('warning');
        $this->assertStringContainsString('2 album', (string) session('warning'));
        $this->assertDatabaseHas('categories', ['id' => $usedCategory->id]);

        // Penghapusan kategori tanpa album wajib berhasil.
        $deleted = $this->actingAs($admin)->delete(route('admin.categories.destroy', $emptyCategory));

        $deleted->assertRedirect(route('admin.categories.index'));
        $deleted->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $emptyCategory->id]);
    }
}
