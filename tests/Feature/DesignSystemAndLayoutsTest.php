<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Models\User;
use App\Services\SiteSettingService;
use Database\Seeders\SiteSettingSeeder;
use Database\Seeders\SocialLinkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class DesignSystemAndLayoutsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_layout_renders_dynamic_site_settings_seo_nav_and_footer_without_admin_charts(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $this->seed(SocialLinkSeeder::class);

        app(SiteSettingService::class)->setMany([
            'site_name' => 'Arsip Humas Lapas Perempuan Semarang',
            'site_tagline' => 'Dokumentasi Kegiatan Pembinaan Terkurasi',
            'instagram_handle' => '@lapasperempuansemarang',
            'instagram_url' => 'https://www.instagram.com/lapasperempuansemarang/',
            'contact_email' => 'dokumentasi@lapasperempuansemarang.id',
            'contact_whatsapp' => '+62 812-3456-7890',
            'footer_disclaimer' => 'Seluruh arsip visual telah lolos verifikasi etika publikasi.',
            'footer_copyright' => '© 2026 Arsip Humas Lapas Perempuan Semarang.',
            'seo_meta_title' => 'Arsip Visual Resmi — Lapas Perempuan Semarang',
            'seo_meta_description' => 'Dokumentasi kegiatan pembinaan, highlight Instagram, dan video karya.',
            'seo_og_image_path' => 'settings/og-default.webp',
        ]);

        $this->app->instance('request', Request::create('/', 'GET'));

        $view = $this->blade(<<<'BLADE'
            @extends('layouts.public')
            @section('title', 'Beranda Dokumentasi — Lapas Perempuan Semarang')
            @section('content')
                <section id="beranda" data-enter>
                    <h1 data-enter-item>Dokumentasi Kegiatan</h1>
                </section>
            @endsection
        BLADE);

        $view->assertSee('Arsip Humas Lapas Perempuan Semarang', false);
        $view->assertSee('Dokumentasi Kegiatan Pembinaan Terkurasi', false);
        $view->assertSee('Beranda Dokumentasi — Lapas Perempuan Semarang', false);
        $view->assertSee('name="description" content="Dokumentasi kegiatan pembinaan, highlight Instagram, dan video karya."', false);
        $view->assertSee('rel="canonical"', false);
        $view->assertSee('property="og:title" content="Beranda Dokumentasi — Lapas Perempuan Semarang"', false);
        $view->assertSee('property="og:description"', false);
        $view->assertSee('property="og:url"', false);
        $expectedOgImage = Storage::disk((string) config('media.disk', 'public'))->url('settings/og-default.webp');

        $view->assertSee('property="og:image" content="'.$expectedOgImage.'"', false);
        $view->assertSee('href="#konten-utama"', false);
        $view->assertSee('href="'.route('home').'"', false);
        $view->assertSee('href="'.route('gallery.index').'"', false);
        $view->assertSee('href="'.route('instagram.index').'"', false);
        $view->assertSee('href="'.route('video.index').'"', false);
        $view->assertSee('href="'.route('about.index').'"', false);
        $view->assertSee('aria-current="page"', false);
        $view->assertSee('https://www.instagram.com/lapasperempuansemarang/', false);
        $view->assertSee('https://www.tiktok.com/@lppsemarang', false);
        $view->assertSee('https://twitter.com/LPP_Semarang', false);
        $view->assertSee('https://www.youtube.com/channel/UCelFb0lzKkQhuFRzvQooCdA', false);
        $view->assertDontSee('Threads', false);
        $view->assertSee('target="_blank"', false);
        $view->assertSee('rel="noopener noreferrer"', false);
        $view->assertSee('aria-controls="public-mobile-nav"', false);
        $view->assertSee(':aria-expanded="mobileMenuOpen.toString()"', false);
        $view->assertSee('Seluruh arsip visual telah lolos verifikasi etika publikasi.', false);
        $view->assertSee('© 2026 Arsip Humas Lapas Perempuan Semarang.', false);
        $view->assertSee('dokumentasi@lapasperempuansemarang.id', false);
        $view->assertSee('https://wa.me/6281234567890', false);
        $view->assertDontSee('admin-charts', false);
    }

    public function test_public_layout_uses_dedicated_page_routes_on_gallery_route_and_safe_fallbacks_when_settings_empty(): void
    {
        SiteSetting::query()->delete();
        SocialLink::query()->delete();
        SocialLink::clearPublicCache();
        app(SiteSettingService::class)->clearCache();

        $this->app->instance('request', Request::create('/galeri', 'GET'));

        $view = $this->blade(<<<'BLADE'
            @extends('layouts.public')
            @section('content')
                <section><h1>Arsip Galeri</h1></section>
            @endsection
        BLADE);

        $view->assertSee('Portal Dokumentasi Lapas Perempuan Semarang', false);
        $view->assertSee('href="'.route('home').'"', false);
        $view->assertSee('href="'.route('gallery.index').'"', false);
        $view->assertSee('href="'.route('instagram.index').'"', false);
        $view->assertSee('href="'.route('video.index').'"', false);
        $view->assertSee('href="'.route('about.index').'"', false);
        $view->assertSee('aria-current="page"', false);
        $view->assertDontSee('Kanal Media Sosial Resmi', false);
    }

    public function test_admin_layout_renders_sidebar_active_state_topbar_logout_and_flash_toast_without_global_charts(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $admin = User::factory()->create([
            'name' => 'Rina Kartika',
        ]);

        $this->actingAs($admin);
        $this->app->instance('request', Request::create('/admin/albums', 'GET'));
        session()->flash('success', 'Album dokumentasi berhasil dipublikasikan.');

        $view = $this->blade(<<<'BLADE'
            @extends('layouts.admin')
            @section('page_title', 'Album & Foto')
            @section('page_subtitle', 'Kelola arsip album kegiatan dan foto WebP.')
            @section('content')
                <p>Daftar album</p>
            @endsection
        BLADE);

        $view->assertSee('name="robots" content="noindex, nofollow"', false);
        $view->assertSee('href="#admin-main-content"', false);
        $view->assertSee('Dashboard', false);
        $view->assertSee('Kategori Kegiatan', false);
        $view->assertSee('Album &amp; Foto', false);
        $view->assertDontSee('&amp;amp;', false);
        $view->assertSee('Highlight Instagram', false);
        $view->assertSee('Galeri Video', false);
        $view->assertSee('Media Sosial', false);
        $view->assertSee('Pengaturan Situs', false);
        $view->assertSee('Profil Admin', false);
        $view->assertSee('Lihat Website Publik', false);
        $view->assertSee('Keluar', false);
        $view->assertSee('name="_token"', false);
        $view->assertSee('Rina Kartika', false);
        $view->assertSee('aria-current="page"', false);
        $view->assertSee('Album dokumentasi berhasil dipublikasikan.', false);
        $view->assertDontSee('admin-charts', false);
    }

    public function test_button_and_status_badge_components_render_all_variants_and_clearance_indicators(): void
    {
        $buttons = $this->blade(<<<'BLADE'
            <x-button variant="primary">Simpan</x-button>
            <x-button variant="secondary">Batal</x-button>
            <x-button variant="outline" href="/galeri">Lihat Arsip</x-button>
            <x-button variant="danger" type="submit">Hapus</x-button>
            <x-button variant="ghost" :loading="true">Memuat</x-button>
        BLADE);

        $buttons->assertSee('<button', false);
        $buttons->assertSee('bg-navy text-white', false);
        $buttons->assertSee('bg-white/80 text-navy-900', false);
        $buttons->assertSee('href="/galeri"', false);
        $buttons->assertSee('bg-danger text-white', false);
        $buttons->assertSee('aria-busy="true"', false);
        $buttons->assertSee('disabled', false);

        $badges = $this->blade(
            <<<'BLADE'
                <x-status-badge :status="$published" :cleared="true" />
                <x-status-badge :status="$draft" :cleared="false" />
                <x-status-badge :status="$reels" />
            BLADE,
            [
                'published' => PublishStatus::Published,
                'draft' => PublishStatus::Draft,
                'reels' => InstagramPostType::Reels,
            ]
        );

        $badges->assertSee('Publik', false);
        $badges->assertSee('Draft', false);
        $badges->assertSee('Reels', false);
        $badges->assertSee('Izin Terverifikasi', false);
        $badges->assertSee('Belum Izin Tayang', false);
    }

    public function test_alert_toast_confirm_modal_section_header_and_empty_state_render_accessibly(): void
    {
        session()->flash('warning', 'Periksa checklist izin publikasi sebelum tayang.');

        $rendered = $this->blade(<<<'BLADE'
            <x-alert type="success" title="Berhasil">Perubahan tersimpan.</x-alert>
            <x-alert type="error" :dismissible="true">Terjadi kesalahan validasi.</x-alert>
            <x-toast />
            <x-confirm-modal
                name="delete-album"
                title="Hapus Album Ini?"
                message="Seluruh foto WebP terkait akan ikut terhapus."
                action="/admin/albums/10"
                method="DELETE"
            />
            <x-section-header
                eyebrow="Arsip Visual"
                title="Dokumentasi Foto Acara"
                description="Telusuri kegiatan pembinaan berdasarkan kategori."
                heading-id="heading-galeri"
            >
                <x-slot:actions>
                    <x-button variant="outline" href="/galeri">Lihat Semua Arsip</x-button>
                </x-slot:actions>
            </x-section-header>
            <x-empty-state
                icon="photo"
                title="Belum ada album terpublikasi"
                description="Tambahkan album dokumentasi baru melalui panel admin."
            >
                <x-button variant="primary" href="/admin/albums/create">Buat Album Baru</x-button>
            </x-empty-state>
        BLADE);

        $rendered->assertSee('role="status"', false);
        $rendered->assertSee('role="alert"', false);
        $rendered->assertSee('aria-label="Tutup pemberitahuan"', false);
        $rendered->assertSee('Periksa checklist izin publikasi sebelum tayang.', false);
        $rendered->assertSee('role="dialog"', false);
        $rendered->assertSee('aria-modal="true"', false);
        $rendered->assertSee('aria-labelledby="confirm-modal-title-delete-album"', false);
        $rendered->assertSee('aria-describedby="confirm-modal-desc-delete-album"', false);
        $rendered->assertSee('name="_method"', false);
        $rendered->assertSee('id="heading-galeri"', false);
        $rendered->assertSee('Arsip Visual', false);
        $rendered->assertSee('Lihat Semua Arsip', false);
        $rendered->assertSee('Belum ada album terpublikasi', false);
        $rendered->assertSee('Buat Album Baru', false);
    }

    public function test_form_components_bind_labels_old_values_and_aria_validation_errors(): void
    {
        $errorBag = new ViewErrorBag;
        $errorBag->put('default', new MessageBag([
            'title' => 'Judul album wajib diisi.',
            'description' => 'Deskripsi minimal 10 karakter.',
            'category_id' => 'Pilih kategori kegiatan yang valid.',
        ]));

        $this->withViewErrors([
            'title' => 'Judul album wajib diisi.',
            'description' => 'Deskripsi minimal 10 karakter.',
            'category_id' => 'Pilih kategori kegiatan yang valid.',
        ]);

        $request = Request::create('/admin/albums/create', 'GET');
        $request->setLaravelSession(session()->driver());
        $this->app->instance('request', $request);

        session()->flashInput([
            'title' => 'Peringatan Hari Kartini 2026',
            'password' => 'rahasia-jangan-muncul',
            'description' => 'Ringkasan acara singkat.',
            'category_id' => '2',
        ]);

        $rendered = $this->blade(
            <<<'BLADE'
                <x-form-input
                    name="title"
                    label="Judul Album"
                    hint="Gunakan nama kegiatan yang jelas."
                    :required="true"
                />
                <x-form-input
                    name="password"
                    type="password"
                    label="Kata Sandi"
                />
                <x-form-textarea
                    name="description"
                    label="Deskripsi Kegiatan"
                    hint="Maksimal 500 karakter."
                    :rows="5"
                />
                <x-form-select
                    name="category_id"
                    label="Kategori Kegiatan"
                    placeholder="Pilih kategori"
                    :options="$categories"
                    :required="true"
                />
            BLADE,
            [
                'categories' => [
                    1 => 'Pembinaan',
                    2 => 'Hari Besar',
                ],
                'errors' => $errorBag,
            ]
        );

        $rendered->assertSee('for="title"', false);
        $rendered->assertSee('value="Peringatan Hari Kartini 2026"', false);
        $rendered->assertSee('aria-required="true"', false);
        $rendered->assertSee('aria-invalid="true"', false);
        $rendered->assertSee('aria-describedby="title-hint title-error"', false);
        $rendered->assertSee('id="title-error" role="alert"', false);
        $rendered->assertSee('Judul album wajib diisi.', false);
        $rendered->assertDontSee('rahasia-jangan-muncul', false);

        $rendered->assertSee('for="description"', false);
        $rendered->assertSee('Ringkasan acara singkat.', false);
        $rendered->assertSee('aria-describedby="description-hint description-error"', false);
        $rendered->assertSee('Deskripsi minimal 10 karakter.', false);

        $rendered->assertSee('for="category_id"', false);
        $rendered->assertSee('Pilih kategori', false);
        $rendered->assertSee('Hari Besar', false);
        $rendered->assertSee('selected', false);
        $rendered->assertSee('Pilih kategori kegiatan yang valid.', false);
    }
}
