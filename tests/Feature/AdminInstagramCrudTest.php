<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Models\InstagramHighlight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class AdminInstagramCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_all_instagram_routes(): void
    {
        $highlight = InstagramHighlight::factory()->create();

        $this->get(route('admin.instagram.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.instagram.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.instagram.store'), [])->assertRedirect(route('admin.login'));
        $this->get(route('admin.instagram.edit', $highlight))->assertRedirect(route('admin.login'));
        $this->put(route('admin.instagram.update', $highlight), [])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.instagram.destroy', $highlight))->assertRedirect(route('admin.login'));
    }

    public function test_instagram_index_supports_search_type_status_filters_and_pagination(): void
    {
        $admin = User::factory()->create();

        InstagramHighlight::factory()->published()->create([
            'post_url' => 'https://www.instagram.com/p/BATIK_KARYA_01/',
            'post_type' => InstagramPostType::Carousel,
            'caption' => 'Pelatihan batik tulis pesisir warga binaan.',
            'sort_order' => 1,
        ]);

        InstagramHighlight::factory()->draft()->create([
            'post_url' => 'https://www.instagram.com/reel/INTERNAL_DRAFT_02/',
            'post_type' => InstagramPostType::Reels,
            'caption' => 'Cuplikan draft acara internal.',
            'sort_order' => 2,
        ]);

        InstagramHighlight::factory()->create([
            'post_url' => 'https://www.instagram.com/p/PENDING_CLEAR_03/',
            'post_type' => InstagramPostType::Post,
            'caption' => 'Postingan menunggu verifikasi izin.',
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => false,
            'sort_order' => 3,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.instagram.index'))
            ->assertOk()
            ->assertSee('Pelatihan batik tulis pesisir warga binaan.')
            ->assertSee('Cuplikan draft acara internal.');

        $this->actingAs($admin)
            ->get(route('admin.instagram.index', ['search' => 'batik']))
            ->assertOk()
            ->assertSee('Pelatihan batik tulis pesisir warga binaan.')
            ->assertDontSee('Cuplikan draft acara internal.');

        $this->actingAs($admin)
            ->get(route('admin.instagram.index', ['post_type' => 'reels']))
            ->assertOk()
            ->assertSee('Cuplikan draft acara internal.')
            ->assertDontSee('Pelatihan batik tulis pesisir warga binaan.');

        $this->actingAs($admin)
            ->get(route('admin.instagram.index', ['status' => 'pending_clearance']))
            ->assertOk()
            ->assertSee('Postingan menunggu verifikasi izin.')
            ->assertDontSee('Pelatihan batik tulis pesisir warga binaan.');

        // Pagination (> 12 item)
        InstagramHighlight::factory()->count(13)->create();
        $pageTwo = $this->actingAs($admin)->get(route('admin.instagram.index', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertSame(2, $pageTwo->viewData('highlights')->currentPage());
    }

    public function test_instagram_post_url_validation_allows_only_official_instagram_domain(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        $invalidUrls = [
            'javascript:alert(1)',
            'https://evil.example.com/p/ABC123/',
            'https://instagram.com.evil.test/p/ABC123/',
            'https://www.instagram.com/',
            'https://www.instagram.com/lapasperempuansemarang/',
            'https://user:pass@www.instagram.com/p/ABC123/',
        ];

        foreach ($invalidUrls as $url) {
            $response = $this->actingAs($admin)
                ->from(route('admin.instagram.create'))
                ->post(route('admin.instagram.store'), [
                    'post_url' => $url,
                    'post_type' => InstagramPostType::Post->value,
                    'caption' => 'Caption uji',
                    'sort_order' => 1,
                    'thumbnail' => UploadedFile::fake()->image('ig.jpg', 800, 1000),
                    'status' => PublishStatus::Draft->value,
                    'is_cleared_for_public' => '0',
                ]);

            $response->assertRedirect(route('admin.instagram.create'));
            $response->assertSessionHasErrors('post_url');
        }

        $this->assertDatabaseCount('instagram_highlights', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_instagram_store_update_replaces_old_webp_enforces_fr13_and_deletes_physical_file(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        // 1. FR-13: status published tanpa is_cleared_for_public WAJIB ditolak.
        $blocked = $this->actingAs($admin)
            ->from(route('admin.instagram.create'))
            ->post(route('admin.instagram.store'), [
                'post_url' => 'https://www.instagram.com/p/LPP_SMG_001/',
                'post_type' => InstagramPostType::Carousel->value,
                'caption' => 'Dokumentasi pembinaan',
                'posted_at' => '2026-12-01',
                'sort_order' => 1,
                'thumbnail' => UploadedFile::fake()->image('thumb-1.jpg', 900, 1125),
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '0',
            ]);

        $blocked->assertRedirect(route('admin.instagram.create'));
        $blocked->assertSessionHasErrors('is_cleared_for_public');
        $this->assertDatabaseCount('instagram_highlights', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // 2. Spoofed MIME file renamed .jpg WAJIB ditolak dengan error validasi thumbnail.
        $spoofed = $this->actingAs($admin)
            ->from(route('admin.instagram.create'))
            ->post(route('admin.instagram.store'), [
                'post_url' => 'https://www.instagram.com/p/LPP_SMG_001/',
                'post_type' => InstagramPostType::Post->value,
                'sort_order' => 1,
                'thumbnail' => UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo "not an image";'),
                'status' => PublishStatus::Draft->value,
                'is_cleared_for_public' => '0',
            ]);

        $spoofed->assertRedirect(route('admin.instagram.create'));
        $spoofed->assertSessionHasErrors('thumbnail');

        // 3. Create valid sebagai Publik + lolos izin publikasi -> tersimpan sebagai WebP lokal.
        $created = $this->actingAs($admin)->post(route('admin.instagram.store'), [
            'post_url' => 'https://instagram.com/reel/LPP_SMG_REEL1/',
            'post_type' => InstagramPostType::Reels->value,
            'caption' => 'Reels pameran UMKM karya warga binaan.',
            'posted_at' => '2026-12-10',
            'sort_order' => 2,
            'thumbnail' => UploadedFile::fake()->image('thumb-1.png', 1080, 1350),
            'status' => PublishStatus::Published->value,
            'is_cleared_for_public' => '1',
        ]);

        $created->assertRedirect(route('admin.instagram.index'));
        $created->assertSessionHas('success');

        $highlight = InstagramHighlight::query()->firstOrFail();
        $firstThumbPath = $highlight->thumbnail_path;

        $this->assertStringStartsWith('instagram/', $firstThumbPath);
        $this->assertStringEndsWith('.webp', $firstThumbPath);
        Storage::disk('public')->assertExists($firstThumbPath);

        $binary = (string) Storage::disk('public')->get($firstThumbPath);
        $this->assertStringStartsWith('RIFF', $binary);
        $this->assertSame('WEBP', substr($binary, 8, 4));
        $this->assertTrue($highlight->isPublished());

        // 4. Update tanpa ganti thumbnail -> file WebP lama tetap utuh.
        $this->actingAs($admin)
            ->put(route('admin.instagram.update', $highlight), [
                'post_url' => 'https://www.instagram.com/lapasperempuansemarang/reel/LPP_SMG_REEL1/',
                'post_type' => InstagramPostType::Reels->value,
                'caption' => 'Caption diperbarui tanpa ganti gambar.',
                'posted_at' => '2026-12-11',
                'sort_order' => 1,
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.instagram.index'));

        $highlight->refresh();
        $this->assertSame($firstThumbPath, $highlight->thumbnail_path);
        Storage::disk('public')->assertExists($firstThumbPath);

        // 5. Update dengan thumbnail pengganti -> file baru tersimpan, file lama otomatis terhapus.
        $this->actingAs($admin)
            ->put(route('admin.instagram.update', $highlight), [
                'post_url' => 'https://www.instagram.com/p/LPP_SMG_002/',
                'post_type' => InstagramPostType::Carousel->value,
                'caption' => 'Thumbnail telah diperbarui.',
                'posted_at' => '2026-12-12',
                'sort_order' => 1,
                'thumbnail' => UploadedFile::fake()->image('thumb-2.jpg', 800, 800),
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '1',
            ])
            ->assertRedirect(route('admin.instagram.index'));

        $highlight->refresh();
        $secondThumbPath = $highlight->thumbnail_path;
        $this->assertNotSame($firstThumbPath, $secondThumbPath);
        Storage::disk('public')->assertMissing($firstThumbPath);
        Storage::disk('public')->assertExists($secondThumbPath);

        // 6. Update menjadi Published tanpa clearance -> ditolak & file saat ini tetap utuh.
        $this->actingAs($admin)
            ->from(route('admin.instagram.edit', $highlight))
            ->put(route('admin.instagram.update', $highlight), [
                'post_url' => $highlight->post_url,
                'post_type' => $highlight->post_type->value,
                'caption' => $highlight->caption,
                'sort_order' => 1,
                'status' => PublishStatus::Published->value,
                'is_cleared_for_public' => '0',
            ])
            ->assertRedirect(route('admin.instagram.edit', $highlight))
            ->assertSessionHasErrors('is_cleared_for_public');

        // 7. Delete -> hapus record DB sekaligus hapus file WebP fisik.
        $this->actingAs($admin)
            ->delete(route('admin.instagram.destroy', $highlight))
            ->assertRedirect(route('admin.instagram.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('instagram_highlights', ['id' => $highlight->id]);
        Storage::disk('public')->assertMissing($secondThumbPath);
    }

    public function test_instagram_create_cleans_up_uploaded_webp_when_database_save_fails(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        InstagramHighlight::creating(static function (): void {
            throw new RuntimeException('Simulasi kegagalan transaksi DB.');
        });

        try {
            $this->withoutExceptionHandling();
            $this->expectException(RuntimeException::class);

            $this->actingAs($admin)->post(route('admin.instagram.store'), [
                'post_url' => 'https://www.instagram.com/p/ROLLBACK_TEST/',
                'post_type' => InstagramPostType::Post->value,
                'sort_order' => 1,
                'thumbnail' => UploadedFile::fake()->image('rollback.jpg', 720, 900),
                'status' => PublishStatus::Draft->value,
                'is_cleared_for_public' => '0',
            ]);
        } finally {
            InstagramHighlight::flushEventListeners();
            $this->assertDatabaseCount('instagram_highlights', 0);
            $this->assertSame([], Storage::disk('public')->allFiles(), 'Tidak boleh ada orphan file WebP saat DB gagal.');
        }
    }
}
