<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class AdminAlbumAndPhotoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_all_album_and_photo_routes(): void
    {
        $category = Category::factory()->create();
        $album = Album::factory()->for($category)->create();
        $photo = Photo::factory()->for($album)->create();

        $this->get(route('admin.albums.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.albums.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.albums.store'), [])->assertRedirect(route('admin.login'));
        $this->get(route('admin.albums.edit', $album))->assertRedirect(route('admin.login'));
        $this->put(route('admin.albums.update', $album), [])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.albums.destroy', $album))->assertRedirect(route('admin.login'));
        $this->post(route('admin.albums.photos.store', $album), [])->assertRedirect(route('admin.login'));
        $this->patch(route('admin.albums.cover.update', [$album, $photo]))->assertRedirect(route('admin.login'));
        $this->patch(route('admin.albums.photos.reorder', $album), [])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.albums.photos.bulk-destroy', $album), [])->assertRedirect(route('admin.login'));
        $this->patch(route('admin.photos.update', $photo), [])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.photos.destroy', $photo))->assertRedirect(route('admin.login'));
    }

    public function test_album_index_supports_search_category_status_filters_pagination_and_avoids_n_plus_one(): void
    {
        $admin = User::factory()->create();
        $catA = Category::factory()->create(['name' => 'Pembinaan', 'sort_order' => 1]);
        $catB = Category::factory()->create(['name' => 'Kunjungan', 'sort_order' => 2]);

        $pubAlbum = Album::factory()->for($catA)->published()->create([
            'title' => 'Pelatihan Batik Tulis',
            'event_date' => '2026-11-20',
            'photographer' => 'Tim Humas',
        ]);
        Photo::factory()->count(4)->for($pubAlbum)->create();

        $draftAlbum = Album::factory()->for($catB)->draft()->create([
            'title' => 'Kunjungan Monitoring Internal',
            'event_date' => '2026-12-01',
        ]);
        Photo::factory()->count(2)->for($draftAlbum)->create();

        $unclearedAlbum = Album::factory()->for($catB)->create([
            'title' => 'Album Menunggu Izin Publik',
            'event_date' => '2026-12-05',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
        ]);

        site_setting('site_name');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($admin)->get(route('admin.albums.index'));

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();
        $response->assertSee('Pelatihan Batik Tulis');
        $response->assertSee('4 foto', false);
        $this->assertLessThanOrEqual(8, $queryCount, "Terlalu banyak query ({$queryCount}) pada index album.");

        // Filter pencarian.
        $this->actingAs($admin)
            ->get(route('admin.albums.index', ['search' => 'Batik']))
            ->assertOk()
            ->assertSee('Pelatihan Batik Tulis')
            ->assertDontSee('Kunjungan Monitoring Internal');

        // Filter kategori.
        $this->actingAs($admin)
            ->get(route('admin.albums.index', ['category_id' => $catB->id]))
            ->assertOk()
            ->assertSee('Kunjungan Monitoring Internal')
            ->assertDontSee('Pelatihan Batik Tulis');

        // Filter status draft.
        $this->actingAs($admin)
            ->get(route('admin.albums.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Kunjungan Monitoring Internal')
            ->assertDontSee('Pelatihan Batik Tulis');

        // Filter status pending_clearance.
        $this->actingAs($admin)
            ->get(route('admin.albums.index', ['status' => 'pending_clearance']))
            ->assertOk()
            ->assertSee($unclearedAlbum->title)
            ->assertDontSee('Pelatihan Batik Tulis');
    }

    public function test_album_cannot_be_published_without_public_clearance_checklist_on_create_and_update(): void
    {
        $admin = User::factory()->create();
        $category = Category::factory()->create();

        // 1. Create dengan status published tetapi is_cleared_for_public = false WAJIB ditolak.
        $blockedCreate = $this->actingAs($admin)
            ->from(route('admin.albums.create'))
            ->post(route('admin.albums.store'), [
                'title' => 'Upacara Hari Kemerdekaan',
                'slug' => '',
                'category_id' => $category->id,
                'event_date' => '2026-08-17',
                'description' => 'Dokumentasi upacara bendera.',
                'photographer' => 'Humas',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '0',
            ]);

        $blockedCreate->assertRedirect(route('admin.albums.create'));
        $blockedCreate->assertSessionHasErrors('is_cleared_for_public');
        $this->assertDatabaseCount('albums', 0);

        // 2. Create sebagai Draft tanpa checklist -> berhasil dan redirect langsung ke halaman Edit/Kelola Album.
        $draftCreate = $this->actingAs($admin)->post(route('admin.albums.store'), [
            'title' => 'Upacara Hari Kemerdekaan',
            'slug' => '',
            'category_id' => $category->id,
            'event_date' => '2026-08-17',
            'description' => 'Dokumentasi upacara bendera.',
            'photographer' => 'Humas',
            'status' => PublishStatus::Draft->value,
            'is_cleared_for_public' => '0',
        ]);

        $album = Album::query()->firstOrFail();
        $draftCreate->assertRedirect(route('admin.albums.edit', $album));
        $this->assertSame('upacara-hari-kemerdekaan', $album->slug);
        $this->assertSame(PublishStatus::Draft, $album->status);
        $this->assertFalse($album->is_cleared_for_public);

        // 3. Update ke Published tanpa checklist WAJIB ditolak.
        $blockedUpdate = $this->actingAs($admin)
            ->from(route('admin.albums.edit', $album))
            ->put(route('admin.albums.update', $album), [
                'title' => $album->title,
                'slug' => $album->slug,
                'category_id' => $category->id,
                'event_date' => '2026-08-17',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '0',
            ]);

        $blockedUpdate->assertRedirect(route('admin.albums.edit', $album));
        $blockedUpdate->assertSessionHasErrors('is_cleared_for_public');
        $this->assertSame(PublishStatus::Draft, $album->fresh()->status);

        // 4. Update ke Published DENGAN checklist dicentang -> berhasil!
        $publishedUpdate = $this->actingAs($admin)
            ->put(route('admin.albums.update', $album), [
                'title' => 'Upacara Hari Kemerdekaan 2026',
                'slug' => $album->slug,
                'category_id' => $category->id,
                'event_date' => '2026-08-17',
                'description' => 'Sudah terverifikasi humas.',
                'photographer' => 'Tim Humas',
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ]);

        $publishedUpdate->assertRedirect(route('admin.albums.edit', $album));
        $publishedUpdate->assertSessionHas('success');

        $fresh = $album->fresh();
        $this->assertSame(PublishStatus::Published, $fresh->status);
        $this->assertTrue($fresh->is_cleared_for_public);
        $this->assertTrue($fresh->isPublished());
    }

    public function test_multi_upload_converts_fifteen_photos_to_webp_auto_sets_cover_and_supports_full_photo_management(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $category = Category::factory()->create();
        $album = Album::factory()->for($category)->draft()->create([
            'cover_photo_path' => null,
        ]);

        // Unggah 15 foto sekaligus (sesuai target PRD Bagian 2).
        $files = [];
        for ($i = 1; $i <= 15; $i++) {
            $files[] = UploadedFile::fake()->image("acara-{$i}.jpg", 1800, 1200);
        }

        $uploadResponse = $this->actingAs($admin)
            ->postJson(route('admin.albums.photos.store', $album), [
                'photos' => $files,
            ]);

        $uploadResponse->assertCreated();
        $uploadResponse->assertJsonCount(15, 'photos');
        $this->assertSame(15, $album->photos()->count());

        $orderedPhotos = $album->photos()->get();
        $firstPhoto = $orderedPhotos->first();
        $secondPhoto = $orderedPhotos->get(1);
        $thirdPhoto = $orderedPhotos->get(2);

        // Verifikasi seluruh file fisik WebP (thumb + large) tersimpan dan foto pertama jadi sampul otomatis.
        $this->assertSame($firstPhoto->thumb_path, $album->fresh()->cover_photo_path);
        foreach ($orderedPhotos as $idx => $photo) {
            $this->assertSame($idx + 1, $photo->sort_order);
            $this->assertStringEndsWith('.webp', $photo->thumb_path);
            $this->assertStringEndsWith('.webp', $photo->large_path);
            Storage::disk('public')->assertExists($photo->thumb_path);
            Storage::disk('public')->assertExists($photo->large_path);
        }

        // 1. Edit caption, alt_text, dan sort_order foto.
        $this->actingAs($admin)
            ->patchJson(route('admin.photos.update', $firstPhoto), [
                'caption' => 'Pembukaan acara pelatihan membatik tulis.',
                'alt_text' => 'Instruktur memberikan pengarahan pelatihan batik',
                'sort_order' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('photo.caption', 'Pembukaan acara pelatihan membatik tulis.')
            ->assertJsonPath('photo.alt_text', 'Instruktur memberikan pengarahan pelatihan batik');

        $this->assertDatabaseHas('photos', [
            'id' => $firstPhoto->id,
            'caption' => 'Pembukaan acara pelatihan membatik tulis.',
            'alt_text' => 'Instruktur memberikan pengarahan pelatihan batik',
        ]);

        // 2. Jadikan foto kedua sebagai sampul album + proteksi IDOR untuk foto album lain.
        $otherAlbum = Album::factory()->for($category)->create();
        $foreignPhoto = Photo::factory()->for($otherAlbum)->create();

        $this->actingAs($admin)
            ->patchJson(route('admin.albums.cover.update', [$album, $foreignPhoto]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->patchJson(route('admin.albums.cover.update', [$album, $secondPhoto]))
            ->assertOk()
            ->assertJsonPath('album_cover_path', $secondPhoto->thumb_path);

        $this->assertSame($secondPhoto->thumb_path, $album->fresh()->cover_photo_path);

        // 3. Reorder foto (pindahkan foto ke-3 ke posisi pertama).
        $newOrderIds = array_merge(
            [$thirdPhoto->id, $firstPhoto->id, $secondPhoto->id],
            $orderedPhotos->slice(3)->pluck('id')->all()
        );

        $this->actingAs($admin)
            ->patchJson(route('admin.albums.photos.reorder', $album), [
                'photo_ids' => $newOrderIds,
            ])
            ->assertOk();

        $this->assertSame(
            [$thirdPhoto->id, $firstPhoto->id, $secondPhoto->id],
            $album->photos()->take(3)->pluck('id')->all()
        );

        // 4. Hapus foto satuan yang sedang menjadi sampul ($secondPhoto) -> file terhapus & sampul otomatis pindah ke foto #1 ($thirdPhoto).
        $this->actingAs($admin)
            ->deleteJson(route('admin.photos.destroy', $secondPhoto))
            ->assertOk()
            ->assertJsonPath('album_cover_path', $thirdPhoto->thumb_path);

        $this->assertDatabaseMissing('photos', ['id' => $secondPhoto->id]);
        Storage::disk('public')->assertMissing($secondPhoto->thumb_path);
        Storage::disk('public')->assertMissing($secondPhoto->large_path);
        $this->assertSame($thirdPhoto->thumb_path, $album->fresh()->cover_photo_path);

        // 5. Bulk delete 3 foto terpilih (termasuk sampul aktif $thirdPhoto + uji abaikan ID asing).
        $fourthPhoto = $orderedPhotos->get(3);
        $bulkResponse = $this->actingAs($admin)
            ->deleteJson(route('admin.albums.photos.bulk-destroy', $album), [
                'photo_ids' => [$thirdPhoto->id, $firstPhoto->id, $fourthPhoto->id, $foreignPhoto->id],
            ]);

        $bulkResponse->assertOk();
        $bulkResponse->assertJsonPath('deleted_count', 3);

        // Foto album lain tetap aman tidak tersentuh.
        $this->assertDatabaseHas('photos', ['id' => $foreignPhoto->id]);

        // Ketiga foto terpilih + file WebP-nya benar-benar terhapus dan sampul otomatis bergeser ke foto tersisa pertama.
        foreach ([$thirdPhoto, $firstPhoto, $fourthPhoto] as $removed) {
            $this->assertDatabaseMissing('photos', ['id' => $removed->id]);
            Storage::disk('public')->assertMissing($removed->thumb_path);
            Storage::disk('public')->assertMissing($removed->large_path);
        }

        $nextExpectedCover = $album->photos()->first();
        $this->assertNotNull($nextExpectedCover);
        $this->assertSame($nextExpectedCover->thumb_path, $album->fresh()->cover_photo_path);
    }

    public function test_failed_db_transaction_during_photo_upload_cleans_up_all_written_webp_files(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $category = Category::factory()->create();
        $album = Album::factory()->for($category)->draft()->create(['cover_photo_path' => null]);

        // Simulasikan kegagalan DB tepat saat baris Photo akan disimpan.
        Photo::creating(static function (): void {
            throw new RuntimeException('Simulasi kegagalan transaksi database.');
        });

        try {
            $response = $this->actingAs($admin)
                ->postJson(route('admin.albums.photos.store', $album), [
                    'photos' => [
                        UploadedFile::fake()->image('gagal-1.jpg', 1200, 800),
                        UploadedFile::fake()->image('gagal-2.png', 1000, 700),
                    ],
                ]);

            $response->assertStatus(500);
            $this->assertDatabaseCount('photos', 0);
            $this->assertSame(
                [],
                Storage::disk('public')->allFiles(),
                'Design for failure: tidak boleh ada file WebP orphan tertinggal ketika transaksi DB gagal.'
            );
        } finally {
            Photo::flushEventListeners();
        }
    }

    public function test_deleting_album_removes_all_photo_webp_files_and_standalone_cover_without_orphans(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $category = Category::factory()->create();

        // Buat album dengan sampul mandiri (mirip hasil DemoContentSeeder) + 3 foto terunggah.
        $standaloneCover = 'albums/standalone/custom-cover.webp';
        Storage::disk('public')->put($standaloneCover, 'RIFF0000WEBP');

        $album = Album::factory()->for($category)->published()->create([
            'cover_photo_path' => $standaloneCover,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.albums.photos.store', $album), [
                'photos' => [
                    UploadedFile::fake()->image('p1.jpg', 1400, 900),
                    UploadedFile::fake()->image('p2.jpg', 1400, 900),
                    UploadedFile::fake()->image('p3.png', 1400, 900),
                ],
            ])
            ->assertCreated();

        $allPathsBeforeDelete = $album->photos()
            ->get()
            ->flatMap(static fn (Photo $photo): array => [$photo->thumb_path, $photo->large_path])
            ->push($standaloneCover)
            ->all();

        foreach ($allPathsBeforeDelete as $path) {
            Storage::disk('public')->assertExists($path);
        }

        // Hapus album -> record album, seluruh record foto, seluruh file WebP foto, dan sampul mandiri wajib bersih.
        $this->actingAs($admin)
            ->delete(route('admin.albums.destroy', $album))
            ->assertRedirect(route('admin.albums.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('albums', ['id' => $album->id]);
        $this->assertSame(0, Photo::query()->where('album_id', $album->id)->count());

        foreach ($allPathsBeforeDelete as $path) {
            Storage::disk('public')->assertMissing($path);
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_upload_validation_rejects_invalid_mime_and_oversized_files(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $category = Category::factory()->create();
        $album = Album::factory()->for($category)->draft()->create(['cover_photo_path' => null]);

        $this->actingAs($admin)
            ->postJson(route('admin.albums.photos.store', $album), [
                'photos' => [
                    UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photos.0');

        $this->actingAs($admin)
            ->postJson(route('admin.albums.photos.store', $album), [
                'photos' => [
                    UploadedFile::fake()->create('terlalu-besar.jpg', 20481, 'image/jpeg'),
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photos.0');

        $this->assertDatabaseCount('photos', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_album_edit_page_renders_accessible_uploader_clearance_checkbox_and_isolated_js_bundle(): void
    {
        $admin = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Pembinaan']);
        $album = Album::factory()->for($category)->draft()->create([
            'title' => 'Workshop Kerajinan Tangan',
        ]);
        Photo::factory()->count(2)->for($album)->create();

        $response = $this->actingAs($admin)->get(route('admin.albums.edit', $album));

        $response->assertOk();
        $response->assertSee('Workshop Kerajinan Tangan');
        $response->assertSee('aria-live="polite"', false);
        $response->assertSee('id="album-photo-manager-data"', false);
        $response->assertSee('admin-album-photos', false);
        $response->assertDontSee('admin-charts', false);
        $response->assertSee('Izin publikasi sudah diverifikasi', false);
        $response->assertSee('Pilih Foto dari Perangkat', false);
        $response->assertSee('20 MB', false);
        $response->assertSee('"maxUploadKb":20480', false);
    }
}
