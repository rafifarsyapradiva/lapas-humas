<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDateSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_albums_admin_index_sorts_by_event_date_desc_and_asc_with_filters_and_pagination(): void
    {
        $admin = User::factory()->create();
        $catA = Category::factory()->create(['name' => 'Pembinaan', 'sort_order' => 1]);
        $catB = Category::factory()->create(['name' => 'Kunjungan', 'sort_order' => 2]);

        $oldest = Album::factory()->for($catA)->published()->create([
            'title' => 'Album Terlama 2025',
            'event_date' => '2025-05-10',
        ]);
        $middle = Album::factory()->for($catA)->published()->create([
            'title' => 'Album Tengah 2026',
            'event_date' => '2026-06-15',
        ]);
        $newest = Album::factory()->for($catA)->published()->create([
            'title' => 'Album Terbaru 2026',
            'event_date' => '2026-12-20',
        ]);
        $otherCat = Album::factory()->for($catB)->draft()->create([
            'title' => 'Album Draft Kategori Lain',
            'event_date' => '2026-12-25',
        ]);

        // Default: Terbaru -> Terlama (DESC)
        $defaultResp = $this->actingAs($admin)->get(route('admin.albums.index'));
        $defaultResp->assertOk();
        $this->assertSame(
            [$otherCat->id, $newest->id, $middle->id, $oldest->id],
            $defaultResp->viewData('albums')->getCollection()->pluck('id')->all()
        );
        $defaultResp->assertSee('aria-sort="descending"', false);

        // Terlama -> Terbaru (ASC)
        $ascResp = $this->actingAs($admin)->get(route('admin.albums.index', ['sort' => 'asc']));
        $ascResp->assertOk();
        $this->assertSame(
            [$oldest->id, $middle->id, $newest->id, $otherCat->id],
            $ascResp->viewData('albums')->getCollection()->pluck('id')->all()
        );
        $ascResp->assertSee('aria-sort="ascending"', false);

        // Kombinasi sort=asc + filter kategori + status + search + pagination
        for ($i = 1; $i <= 10; $i++) {
            $day = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Album::factory()->for($catA)->published()->create([
                'title' => "Kegiatan Batik {$i}",
                'event_date' => "2026-01-{$day}",
            ]);
        }

        $filteredPage1 = $this->actingAs($admin)->get(route('admin.albums.index', [
            'sort' => 'asc',
            'status' => 'published',
            'category_id' => $catA->id,
            'search' => 'Batik',
        ]));
        $filteredPage1->assertOk();
        $filteredPage1->assertSee('sort=asc', false);
        $filteredPage1->assertSee('Kegiatan Batik 1');
        $filteredPage1->assertDontSee('Kegiatan Batik 10');

        $filteredPage2 = $this->actingAs($admin)->get(route('admin.albums.index', [
            'sort' => 'asc',
            'status' => 'published',
            'category_id' => $catA->id,
            'search' => 'Batik',
            'page' => 2,
        ]));
        $filteredPage2->assertOk();
        $filteredPage2->assertSee('Kegiatan Batik 10');
        $this->assertSame(2, $filteredPage2->viewData('albums')->currentPage());
    }

    public function test_instagram_admin_index_sorts_by_posted_at_and_keeps_null_dates_last(): void
    {
        $admin = User::factory()->create();

        // Sengaja beri sort_order terbalik untuk memastikan daftar admin tidak lagi tertahan sort_order.
        $oldest = InstagramHighlight::factory()->published()->create([
            'caption' => 'Postingan Terlama',
            'posted_at' => '2025-03-01',
            'sort_order' => 1,
        ]);
        $newest = InstagramHighlight::factory()->published()->create([
            'caption' => 'Postingan Terbaru',
            'posted_at' => '2026-12-28',
            'sort_order' => 99,
        ]);
        $middle = InstagramHighlight::factory()->published()->create([
            'caption' => 'Postingan Tengah',
            'posted_at' => '2026-07-14',
            'sort_order' => 50,
        ]);
        $nullDate = InstagramHighlight::factory()->published()->create([
            'caption' => 'Postingan Tanpa Tanggal',
            'posted_at' => null,
            'sort_order' => 2,
        ]);

        // Default (DESC): newest -> middle -> oldest -> nullDate (tetap di bawah)
        $descResp = $this->actingAs($admin)->get(route('admin.instagram.index'));
        $descResp->assertOk();
        $this->assertSame(
            [$newest->id, $middle->id, $oldest->id, $nullDate->id],
            $descResp->viewData('highlights')->getCollection()->pluck('id')->all()
        );
        $descResp->assertSee('Belum diatur');

        // ASC: oldest -> middle -> newest -> nullDate (tetap di bawah, bukan paling atas)
        $ascResp = $this->actingAs($admin)->get(route('admin.instagram.index', ['sort' => 'asc']));
        $ascResp->assertOk();
        $this->assertSame(
            [$oldest->id, $middle->id, $newest->id, $nullDate->id],
            $ascResp->viewData('highlights')->getCollection()->pluck('id')->all()
        );

        // Kombinasi sort + post_type + search
        $filtered = $this->actingAs($admin)->get(route('admin.instagram.index', [
            'sort' => 'asc',
            'post_type' => $oldest->post_type->value,
            'search' => 'Postingan',
        ]));
        $filtered->assertOk();
        $filtered->assertSee('Postingan Terlama');
    }

    public function test_videos_admin_index_sorts_by_video_date_and_keeps_null_dates_last(): void
    {
        $admin = User::factory()->create();

        // Sengaja beri is_featured=true dan sort_order=1 pada video lama untuk memastikan urutan admin memakai video_date.
        $oldestFeatured = Video::factory()->published()->featured()->create([
            'title' => 'Video Lama Unggulan',
            'video_date' => '2025-02-01',
            'sort_order' => 1,
        ]);
        $middle = Video::factory()->published()->create([
            'title' => 'Video Tengah',
            'video_date' => '2026-06-01',
            'sort_order' => 5,
        ]);
        $newest = Video::factory()->published()->create([
            'title' => 'Video Terbaru',
            'video_date' => '2026-12-30',
            'sort_order' => 20,
        ]);
        $nullDate = Video::factory()->published()->create([
            'title' => 'Video Tanggal Kosong',
            'video_date' => '2026-01-01',
            'sort_order' => 2,
        ]);
        DB::table('videos')->where('id', $nullDate->id)->update(['video_date' => null]);

        // Default (DESC): newest -> middle -> oldestFeatured -> nullDate
        $descResp = $this->actingAs($admin)->get(route('admin.videos.index'));
        $descResp->assertOk();
        $this->assertSame(
            [$newest->id, $middle->id, $oldestFeatured->id, $nullDate->id],
            $descResp->viewData('videos')->getCollection()->pluck('id')->all()
        );

        // ASC: oldestFeatured -> middle -> newest -> nullDate (tetap di bawah)
        $ascResp = $this->actingAs($admin)->get(route('admin.videos.index', ['sort' => 'asc']));
        $ascResp->assertOk();
        $this->assertSame(
            [$oldestFeatured->id, $middle->id, $newest->id, $nullDate->id],
            $ascResp->viewData('videos')->getCollection()->pluck('id')->all()
        );
    }

    public function test_invalid_sort_parameters_and_empty_states_are_handled_safely_without_errors(): void
    {
        $admin = User::factory()->create();
        $category = Category::factory()->create();

        // Empty state dengan sort=asc tidak menimbulkan error pada ketiga modul
        $this->actingAs($admin)->get(route('admin.albums.index', ['sort' => 'asc']))->assertOk()->assertSee('Belum ada album');
        $this->actingAs($admin)->get(route('admin.instagram.index', ['sort' => 'asc']))->assertOk()->assertSee('Belum ada highlight Instagram');
        $this->actingAs($admin)->get(route('admin.videos.index', ['sort' => 'asc']))->assertOk()->assertSee('Belum ada video');

        $old = Album::factory()->for($category)->create(['event_date' => '2025-01-01']);
        $new = Album::factory()->for($category)->create(['event_date' => '2026-12-31']);

        // Input query berbahaya / tidak valid wajib fallback ke default 'desc'
        foreach ([
            route('admin.albums.index', ['sort' => 'invalid', 'direction' => 'DROP']),
            route('admin.albums.index').'?sort[]=evil',
            route('admin.instagram.index', ['sort' => 'event_date;DROP TABLE albums']),
            route('admin.videos.index', ['sort' => 'DROP TABLE videos']),
        ] as $url) {
            $resp = $this->actingAs($admin)->get($url);
            $resp->assertOk();
            $this->assertSame('desc', $resp->viewData('filters')['sort']);
        }

        $fallbackResp = $this->actingAs($admin)->get(route('admin.albums.index', ['sort' => 'invalid', 'direction' => 'DROP']));
        $this->assertSame([$new->id, $old->id], $fallbackResp->viewData('albums')->getCollection()->pluck('id')->all());
    }

    public function test_identical_dates_paginate_deterministically_without_duplicates_or_missing_rows(): void
    {
        $admin = User::factory()->create();
        $category = Category::factory()->create();

        $createdIds = [];
        for ($i = 1; $i <= 12; $i++) {
            $album = Album::factory()->for($category)->create([
                'title' => "Album Tanggal Sama #{$i}",
                'event_date' => '2026-10-10',
                'created_at' => '2026-10-10 10:00:00',
            ]);
            $createdIds[] = $album->id;
        }

        $page1 = $this->actingAs($admin)->get(route('admin.albums.index', ['sort' => 'desc', 'page' => 1]));
        $page2 = $this->actingAs($admin)->get(route('admin.albums.index', ['sort' => 'desc', 'page' => 2]));

        $page1Ids = $page1->viewData('albums')->getCollection()->pluck('id')->all();
        $page2Ids = $page2->viewData('albums')->getCollection()->pluck('id')->all();

        $this->assertCount(9, $page1Ids);
        $this->assertCount(3, $page2Ids);
        $this->assertSame([], array_intersect($page1Ids, $page2Ids));
        $this->assertSame(array_reverse($createdIds), array_merge($page1Ids, $page2Ids));
    }

    public function test_editing_caption_preserves_date_order_while_editing_date_reorders_item(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        $older = InstagramHighlight::factory()->published()->create([
            'post_url' => 'https://www.instagram.com/p/OLDER_POST/',
            'post_type' => InstagramPostType::Post,
            'caption' => 'Caption lama',
            'posted_at' => '2026-01-10',
        ]);

        $newer = InstagramHighlight::factory()->published()->create([
            'post_url' => 'https://www.instagram.com/p/NEWER_POST/',
            'post_type' => InstagramPostType::Post,
            'caption' => 'Caption baru',
            'posted_at' => '2026-11-10',
        ]);

        // 1. Edit caption item lama (tanpa ubah tanggal) -> tetap di bawah item lebih baru!
        $this->actingAs($admin)->put(route('admin.instagram.update', $older), [
            'post_url' => $older->post_url,
            'post_type' => $older->post_type->value,
            'caption' => 'Caption lama diperbaiki typo',
            'posted_at' => '2026-01-10',
            'sort_order' => $older->sort_order,
            'status' => PublishStatus::Published->value,
            'is_cleared_for_public' => '1',
        ])->assertRedirect(route('admin.instagram.index'));

        $afterCaptionEdit = $this->actingAs($admin)->get(route('admin.instagram.index'));
        $this->assertSame(
            [$newer->id, $older->id],
            $afterCaptionEdit->viewData('highlights')->getCollection()->pluck('id')->all()
        );

        // 2. Ubah tanggal item lama menjadi lebih baru -> otomatis pindah ke posisi teratas!
        $this->actingAs($admin)->put(route('admin.instagram.update', $older), [
            'post_url' => $older->post_url,
            'post_type' => $older->post_type->value,
            'caption' => 'Caption lama diperbaiki typo',
            'posted_at' => '2026-12-25',
            'sort_order' => $older->sort_order,
            'status' => PublishStatus::Published->value,
            'is_cleared_for_public' => '1',
        ])->assertRedirect(route('admin.instagram.index'));

        $afterDateEdit = $this->actingAs($admin)->get(route('admin.instagram.index'));
        $this->assertSame(
            [$older->id, $newer->id],
            $afterDateEdit->viewData('highlights')->getCollection()->pluck('id')->all()
        );

        // 3. Tambah item baru bertanggal paling baru -> langsung muncul paling atas!
        $this->actingAs($admin)->post(route('admin.instagram.store'), [
            'post_url' => 'https://www.instagram.com/p/BRAND_NEW_POST/',
            'post_type' => InstagramPostType::Carousel->value,
            'caption' => 'Postingan paling baru',
            'posted_at' => '2026-12-31',
            'sort_order' => 999,
            'thumbnail' => UploadedFile::fake()->image('brand-new.jpg', 800, 1000),
            'status' => PublishStatus::Published->value,
            'is_cleared_for_public' => '1',
        ])->assertRedirect(route('admin.instagram.index'));

        $newestItem = InstagramHighlight::query()->where('post_url', 'https://www.instagram.com/p/BRAND_NEW_POST/')->firstOrFail();
        $afterCreate = $this->actingAs($admin)->get(route('admin.instagram.index'));
        $this->assertSame(
            [$newestItem->id, $older->id, $newer->id],
            $afterCreate->viewData('highlights')->getCollection()->pluck('id')->all()
        );
    }
}
