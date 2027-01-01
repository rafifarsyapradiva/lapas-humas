<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Photo;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Video;
use App\Services\SiteSettingService;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_all_settings_routes(): void
    {
        $this->get(route('admin.settings.edit'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.settings.update'), [])->assertRedirect(route('admin.login'));
        $this->post(route('admin.settings.reset'))->assertRedirect(route('admin.login'));
    }

    public function test_settings_page_renders_accessible_aria_five_tabs_and_live_auto_stats(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();

        $category = Category::factory()->create();
        $album = Album::factory()->for($category)->published()->create();
        Photo::factory()->count(5)->for($album)->create();
        InstagramHighlight::factory()->published()->count(3)->create();
        InstagramHighlight::factory()->draft()->count(2)->create();
        Video::factory()->published()->count(2)->create();

        $response = $this->actingAs($admin)->get(route('admin.settings.edit'));

        $response->assertOk();
        $response->assertSee('role="tablist"', false);
        $response->assertSee('role="tab"', false);
        $response->assertSee('role="tabpanel"', false);
        $response->assertSee('id="settings-tab-hero"', false);
        $response->assertSee('id="settings-tab-home_sections"', false);
        $response->assertSee('id="settings-tab-stats"', false);
        $response->assertSee('id="settings-tab-about"', false);
        $response->assertSee('id="settings-tab-social_contact"', false);
        $response->assertSee('id="settings-tab-seo_media"', false);
        $response->assertSee('id="settings-panel-hero"', false);
        $response->assertSee('id="settings-panel-home_sections"', false);
        $response->assertSee('id="settings-panel-stats"', false);
        $response->assertSee('id="settings-panel-about"', false);
        $response->assertSee('id="settings-panel-social_contact"', false);
        $response->assertSee('id="settings-panel-seo_media"', false);
        $response->assertSee('Section Dokumentasi');
        $response->assertSee('Section Berita');
        $response->assertSee('Section Video');
        $response->assertSee('admin-media-forms', false);

        $autoStats = $response->viewData('autoStats');
        $this->assertSame(1, $autoStats['albums']);
        $this->assertSame(3, $autoStats['news']);
        $this->assertSame(2, $autoStats['videos']);
    }

    public function test_updating_settings_persists_all_five_tabs_refreshes_cache_and_cleans_stale_images(): void
    {
        Storage::fake('public');
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();

        // Hangatkan cache sebelum update untuk memverifikasi invalidasi cache-aside.
        $settingService = app(SiteSettingService::class);
        $this->assertSame('auto', $settingService->get('stats_mode'));

        $payload = $this->validSettingsPayload([
            'active_tab' => 'social_contact',
            'site_name' => 'Arsip Humas Lapas Perempuan Semarang',
            'hero_title' => 'Etalase Resmi Dokumentasi Pembinaan',
            'stats_mode' => 'manual',
            'stats_albums_manual' => '42',
            'stats_photos_manual' => '680',
            'stats_videos_manual' => '19',
            'about_title' => 'Mengenal Portal Dokumentasi Kami',
            'instagram_handle' => 'lapasperempuansemarang', // tanpa '@' harus otomatis dinormalkan -> '@lapasperempuansemarang'
            'instagram_url' => 'https://www.instagram.com/lapasperempuansemarang/',
            'contact_email' => 'media@lapasperempuansemarang.id',
            'contact_whatsapp' => '+62 812-3456-7890',
            'footer_copyright' => '© 2026 Humas Lapas Perempuan Semarang.',
            'seo_meta_title' => 'Arsip Resmi Lapas Perempuan Semarang',
            'seo_meta_description' => 'Kumpulan album foto, sorotan Instagram, dan video kegiatan pembinaan.',
            'watermark_enabled' => '1',
            'watermark_text' => '© Humas LPP Semarang',
            'hero_image' => UploadedFile::fake()->image('hero-1.jpg', 1800, 1000),
            'hero_collage_image_2' => UploadedFile::fake()->image('collage-2.png', 1000, 750),
            'hero_collage_image_3' => UploadedFile::fake()->image('collage-3.jpg', 1000, 750),
            'about_image' => UploadedFile::fake()->image('about-1.jpg', 1200, 900),
            'seo_og_image' => UploadedFile::fake()->image('og-1.png', 1200, 630),
        ]);

        $response = $this->actingAs($admin)->put(route('admin.settings.update'), $payload);

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'social_contact');

        // Verifikasi cache langsung ter-refresh (baik instance aktif maupun instance baru).
        $freshReader = new SiteSettingService;
        $this->assertSame('Arsip Humas Lapas Perempuan Semarang', site_setting('site_name'));
        $this->assertSame('Etalase Resmi Dokumentasi Pembinaan', $freshReader->get('hero_title'));
        $this->assertSame('manual', $freshReader->get('stats_mode'));
        $this->assertSame('42', $freshReader->get('stats_albums_manual'));
        $this->assertSame('680', $freshReader->get('stats_photos_manual'));
        $this->assertSame('19', $freshReader->get('stats_videos_manual'));
        $this->assertSame('@lapasperempuansemarang', $freshReader->get('instagram_handle'));
        $this->assertSame('media@lapasperempuansemarang.id', $freshReader->get('contact_email'));
        $this->assertSame('1', $freshReader->get('watermark_enabled'));
        $this->assertSame('© Humas LPP Semarang', $freshReader->get('watermark_text'));

        $firstHero = (string) $freshReader->get('hero_image_path');
        $firstCollage2 = (string) $freshReader->get('hero_collage_image_2_path');
        $firstCollage3 = (string) $freshReader->get('hero_collage_image_3_path');
        $firstAbout = (string) $freshReader->get('about_image_path');
        $firstOg = (string) $freshReader->get('seo_og_image_path');

        foreach ([$firstHero, $firstCollage2, $firstCollage3, $firstAbout, $firstOg] as $path) {
            $this->assertStringEndsWith('.webp', $path);
            Storage::disk('public')->assertExists($path);
        }

        // Ganti hero_image & hapus about_image + seo_og_image -> file lama wajib terhapus dari storage!
        $secondPayload = $this->validSettingsPayload([
            'hero_image' => UploadedFile::fake()->image('hero-2.jpg', 1600, 900),
            'remove_about_image' => '1',
            'remove_seo_og_image' => '1',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $secondPayload)
            ->assertRedirect(route('admin.settings.edit'));

        $afterUpdate = new SiteSettingService;
        $secondHero = (string) $afterUpdate->get('hero_image_path');

        $this->assertNotSame($firstHero, $secondHero);
        Storage::disk('public')->assertMissing($firstHero);
        Storage::disk('public')->assertExists($secondHero);

        $this->assertNull($afterUpdate->get('about_image_path'));
        $this->assertNull($afterUpdate->get('seo_og_image_path'));
        Storage::disk('public')->assertMissing($firstAbout);
        Storage::disk('public')->assertMissing($firstOg);

        // Kolase 2 & 3 yang tidak disentuh tetap utuh.
        Storage::disk('public')->assertExists($firstCollage2);
        Storage::disk('public')->assertExists($firstCollage3);
    }

    public function test_settings_validation_rejects_invalid_instagram_url_and_missing_watermark_text(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $this->validSettingsPayload([
                'active_tab' => 'seo_media',
                'instagram_url' => 'https://evil.example.com/lapasperempuansemarang',
                'contact_email' => 'bukan-email-valid',
                'stats_albums_manual' => '-10',
                'watermark_enabled' => '1',
                'watermark_text' => '',
            ]));

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHasErrors([
            'instagram_url',
            'contact_email',
            'stats_albums_manual',
            'watermark_text',
        ]);
    }

    public function test_reset_defaults_restores_text_settings_while_preserving_uploaded_images_and_click_metrics(): void
    {
        Storage::fake('public');
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();
        $settingService = app(SiteSettingService::class);

        // Simpan gambar Hero & ubah beberapa teks + counter klik Instagram.
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->validSettingsPayload([
                'site_name' => 'Nama Kustom Sementara',
                'hero_title' => 'Judul Hero Kustom',
                'stats_mode' => 'manual',
                'hero_image' => UploadedFile::fake()->image('hero-keep.jpg', 1600, 900),
            ]))
            ->assertRedirect(route('admin.settings.edit'));

        $settingService->increment('instagram_profile_clicks', 17);
        $heroPathBeforeReset = (string) site_setting('hero_image_path');
        Storage::disk('public')->assertExists($heroPathBeforeReset);

        // Jalankan reset teks ke default.
        $this->actingAs($admin)
            ->post(route('admin.settings.reset'))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $defaults = SiteSettingSeeder::defaults();
        $freshReader = new SiteSettingService;

        $this->assertSame($defaults['site_name']['value'], $freshReader->get('site_name'));
        $this->assertSame($defaults['hero_title']['value'], $freshReader->get('hero_title'));
        $this->assertSame($defaults['stats_mode']['value'], $freshReader->get('stats_mode'));

        // Gambar terunggah & metrik klik tetap aman!
        $this->assertSame($heroPathBeforeReset, $freshReader->get('hero_image_path'));
        Storage::disk('public')->assertExists($heroPathBeforeReset);
        $this->assertSame('17', $freshReader->get('instagram_profile_clicks'));
    }

    public function test_home_sections_crud_handles_empty_news_subtitle_xss_escaping_validation_and_scoped_reset(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $admin = User::factory()->create();

        // 1. Kondisi default sesuai screenshot: Berita tidak punya subjudul dan tidak merender <p> kosong.
        $initialHome = $this->get(route('home'));
        $initialHome->assertOk();
        $initialHome->assertSee('Dokumentasi Lapas Perempuan Semarang');
        $initialHome->assertSee('Kumpulan arsip foto kegiatan pembinaan, layanan publik, dan agenda resmi yang tersusun rapi dan terbuka untuk masyarakat.');
        $initialHome->assertSee('Berita Lapas Perempuan Semarang');
        $initialHome->assertSee('Video Lapas Perempuan Semarang');
        $initialHome->assertSee('Liputan kegiatan, profil pembinaan, dan karya audio visual pilihan.');
        $this->assertNull(SiteSetting::query()->where('key', 'instagram_section_description')->value('value'));

        // Pastikan section Berita tidak memiliki tag <p> subjudul saat kosong.
        $initialHtml = (string) $initialHome->getContent();
        $this->assertMatchesRegularExpression(
            '/<h2[^>]*id="heading-instagram"[^>]*>.*?<\/h2>\s*<\/div>/s',
            $initialHtml
        );

        // 2. Uji ubah ketiga section (termasuk mengisi subjudul Berita + karakter spesial/XSS payload harus di-escape).
        $xssTitle = 'Judul <script>alert("xss")</script> & Dokumentasi';
        $xssSubtitle = '<b>Subjudul</b> dengan "kutip" & 🎉 emoji';

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->validSettingsPayload([
                'active_tab' => 'home_sections',
                'gallery_section_title' => $xssTitle,
                'gallery_section_subtitle' => $xssSubtitle,
                'instagram_section_title' => 'Kabar Terbaru Pembinaan',
                'instagram_section_description' => 'Informasi agenda resmi dan kegiatan harian terkini.',
                'video_section_title' => 'Galeri Audio Visual Pilihan',
                'video_section_subtitle' => '   ', // spasi saja dinormalisasi ke null
            ]))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('active_tab', 'home_sections');

        $this->assertNull(SiteSetting::query()->where('key', 'video_section_subtitle')->value('value'));

        $updatedHome = $this->get(route('home'));
        $updatedHome->assertOk();
        $updatedHome->assertDontSee('<script>alert("xss")</script>', false);
        $updatedHome->assertDontSee('<b>Subjudul</b>', false);
        $updatedHome->assertSee('Judul &lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt; &amp; Dokumentasi', false);
        $updatedHome->assertSee('&lt;b&gt;Subjudul&lt;/b&gt; dengan &quot;kutip&quot; &amp; 🎉 emoji', false);
        $updatedHome->assertSee('Kabar Terbaru Pembinaan');
        $updatedHome->assertSee('Informasi agenda resmi dan kegiatan harian terkini.');
        $updatedHome->assertSee('Galeri Audio Visual Pilihan');

        // 3. Kosongkan kembali subjudul Berita -> hilang bersih tanpa menyisakan <p> kosong.
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->validSettingsPayload([
                'active_tab' => 'home_sections',
                'instagram_section_title' => 'Kabar Terbaru Pembinaan',
                'instagram_section_description' => '',
                'video_section_title' => 'Galeri Audio Visual Pilihan',
            ]))
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertNull(SiteSetting::query()->where('key', 'instagram_section_description')->value('value'));
        $clearedNewsHome = $this->get(route('home'));
        $clearedNewsHome->assertOk();
        $clearedNewsHome->assertDontSee('Informasi agenda resmi dan kegiatan harian terkini.');

        // 4. Validasi menolak judul kosong, judul > 120 karakter, dan subjudul > 300 karakter.
        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $this->validSettingsPayload([
                'active_tab' => 'home_sections',
                'gallery_section_title' => '   ',
                'instagram_section_title' => str_repeat('A', 121),
                'video_section_subtitle' => str_repeat('B', 301),
            ]))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors([
                'gallery_section_title',
                'instagram_section_title',
                'video_section_subtitle',
            ]);

        // 5. Reset satu section saja (documentation) tidak menimpa section Berita & Video yang diubah.
        $this->actingAs($admin)
            ->post(route('admin.settings.reset', ['scope' => 'documentation']))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('active_tab', 'home_sections');

        $fresh = new SiteSettingService;
        $this->assertSame('Dokumentasi Lapas Perempuan Semarang', $fresh->get('gallery_section_title'));
        $this->assertSame('Kabar Terbaru Pembinaan', $fresh->get('instagram_section_title'));
        $this->assertSame('Galeri Audio Visual Pilihan', $fresh->get('video_section_title'));

        // 6. Reset semua section beranda mengembalikan seluruh 3 section ke default (termasuk Berita subtitle = null).
        $this->actingAs($admin)
            ->post(route('admin.settings.reset', ['scope' => 'home_sections']))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('active_tab', 'home_sections');

        $afterFullReset = new SiteSettingService;
        $this->assertSame('Berita Lapas Perempuan Semarang', $afterFullReset->get('instagram_section_title'));
        $this->assertNull($afterFullReset->get('instagram_section_description'));
        $this->assertSame('Video Lapas Perempuan Semarang', $afterFullReset->get('video_section_title'));

        // Scope reset di luar whitelist harus ditolak validasi.
        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->post(route('admin.settings.reset', ['scope' => 'arbitrary_key']))
            ->assertSessionHasErrors(['scope']);
    }

    public function test_seeder_is_idempotent_and_homepage_falls_back_gracefully_when_settings_table_is_missing(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $countBefore = SiteSetting::query()->count();

        app(SiteSettingService::class)->setMany([
            'gallery_section_title' => 'Judul Kustom Production',
        ]);

        // Seeder dijalankan ulang -> tidak membuat duplikat & tidak menimpa data kustom admin.
        $this->seed(SiteSettingSeeder::class);
        $this->assertSame($countBefore, SiteSetting::query()->count());
        $this->assertSame('Judul Kustom Production', (new SiteSettingService)->get('gallery_section_title'));

        // Simulasikan deploy sebelum migrate: tabel site_settings belum ada -> beranda tetap HTTP 200 dengan default.
        Schema::dropIfExists('site_settings');
        app(SiteSettingService::class)->clearCache();

        $fallbackHome = $this->get(route('home'));
        $fallbackHome->assertOk();
        $fallbackHome->assertSee('Dokumentasi Lapas Perempuan Semarang');
        $fallbackHome->assertSee('Berita Lapas Perempuan Semarang');
        $fallbackHome->assertSee('Video Lapas Perempuan Semarang');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validSettingsPayload(array $overrides = []): array
    {
        $defaults = SiteSettingSeeder::defaults();

        $base = [
            'active_tab' => 'hero',
            'site_name' => (string) $defaults['site_name']['value'],
            'site_tagline' => (string) $defaults['site_tagline']['value'],
            'hero_title' => (string) $defaults['hero_title']['value'],
            'hero_subtitle' => (string) $defaults['hero_subtitle']['value'],
            'hero_cta_primary_label' => (string) $defaults['hero_cta_primary_label']['value'],
            'hero_cta_secondary_label' => (string) $defaults['hero_cta_secondary_label']['value'],
            'gallery_section_title' => (string) $defaults['gallery_section_title']['value'],
            'gallery_section_subtitle' => (string) $defaults['gallery_section_subtitle']['value'],
            'video_section_title' => (string) $defaults['video_section_title']['value'],
            'video_section_subtitle' => (string) $defaults['video_section_subtitle']['value'],
            'stats_mode' => 'auto',
            'stats_albums_label' => (string) $defaults['stats_albums_label']['value'],
            'stats_albums_manual' => '0',
            'stats_photos_label' => (string) $defaults['stats_photos_label']['value'],
            'stats_photos_manual' => '0',
            'stats_videos_label' => (string) $defaults['stats_videos_label']['value'],
            'stats_videos_manual' => '0',
            'about_title' => (string) $defaults['about_title']['value'],
            'about_description' => (string) $defaults['about_description']['value'],
            'about_credit' => (string) $defaults['about_credit']['value'],
            'about_publication_notice' => (string) $defaults['about_publication_notice']['value'],
            'instagram_handle' => (string) $defaults['instagram_handle']['value'],
            'instagram_url' => (string) $defaults['instagram_url']['value'],
            'instagram_section_title' => (string) $defaults['instagram_section_title']['value'],
            'instagram_section_description' => (string) $defaults['instagram_section_description']['value'],
            'contact_email' => (string) $defaults['contact_email']['value'],
            'contact_whatsapp' => '',
            'contact_address' => (string) $defaults['contact_address']['value'],
            'footer_copyright' => (string) $defaults['footer_copyright']['value'],
            'footer_disclaimer' => (string) $defaults['footer_disclaimer']['value'],
            'seo_meta_title' => (string) $defaults['seo_meta_title']['value'],
            'seo_meta_description' => (string) $defaults['seo_meta_description']['value'],
            'watermark_enabled' => '0',
            'watermark_text' => (string) $defaults['watermark_text']['value'],
        ];

        return array_merge($base, $overrides);
    }
}
