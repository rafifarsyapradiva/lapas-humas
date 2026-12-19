<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Services\SiteSettingService;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Sumber tunggal (single source of truth) nilai default seluruh site_settings
     * lintas 7 grup agar halaman publik 100% bebas teks hardcoded dan mudah di-reset di Admin.
     *
     * @return array<string, array{value: ?string, group: string}>
     */
    public static function defaults(): array
    {
        return [
            // Grup: hero (Identitas, Hero & Judul Section Utama)
            'site_name' => [
                'value' => 'Portal Dokumentasi Lapas Perempuan Semarang',
                'group' => 'hero',
            ],
            'site_tagline' => [
                'value' => 'Etalase Visual Kegiatan Pembinaan & Karya Dokumentasi',
                'group' => 'hero',
            ],
            'site_logo_path' => [
                'value' => null,
                'group' => 'hero',
            ],
            'hero_title' => [
                'value' => 'Dokumentasi Visual Kegiatan Lapas Perempuan Semarang',
                'group' => 'hero',
            ],
            'hero_subtitle' => [
                'value' => 'Arsip foto kegiatan pembinaan, sorotan unggahan resmi @lapasperempuansemarang, dan galeri karya video yang tertata rapi, transparan, serta mudah diakses publik.',
                'group' => 'hero',
            ],
            'hero_cta_primary_label' => [
                'value' => 'Lihat Dokumentasi Foto',
                'group' => 'hero',
            ],
            'hero_cta_secondary_label' => [
                'value' => 'Tonton Galeri Video',
                'group' => 'hero',
            ],
            'hero_image_path' => [
                'value' => null,
                'group' => 'hero',
            ],
            'hero_collage_image_2_path' => [
                'value' => null,
                'group' => 'hero',
            ],
            'hero_collage_image_3_path' => [
                'value' => null,
                'group' => 'hero',
            ],
            'gallery_section_title' => [
                'value' => 'Dokumentasi Lapas Perempuan Semarang',
                'group' => 'hero',
            ],
            'gallery_section_subtitle' => [
                'value' => 'Kumpulan arsip foto kegiatan pembinaan, layanan publik, dan agenda resmi yang tersusun rapi dan terbuka untuk masyarakat.',
                'group' => 'hero',
            ],
            'video_section_title' => [
                'value' => 'Video Lapas Perempuan Semarang',
                'group' => 'hero',
            ],
            'video_section_subtitle' => [
                'value' => 'Liputan kegiatan, profil pembinaan, dan karya audio visual pilihan.',
                'group' => 'hero',
            ],

            // Grup: stats (Pita Ringkasan Statistik)
            'stats_mode' => [
                'value' => 'auto',
                'group' => 'stats',
            ],
            'stats_albums_label' => [
                'value' => 'Dokumentasi',
                'group' => 'stats',
            ],
            'stats_albums_manual' => [
                'value' => '0',
                'group' => 'stats',
            ],
            'stats_photos_label' => [
                'value' => 'Berita',
                'group' => 'stats',
            ],
            'stats_photos_manual' => [
                'value' => '0',
                'group' => 'stats',
            ],
            'stats_videos_label' => [
                'value' => 'Video',
                'group' => 'stats',
            ],
            'stats_videos_manual' => [
                'value' => '0',
                'group' => 'stats',
            ],

            // Grup: about (Tentang Website & Catatan Etika Publikasi)
            'about_title' => [
                'value' => 'Tentang Portal Dokumentasi Ini',
                'group' => 'about',
            ],
            'about_description' => [
                'value' => 'Website ini berfungsi sebagai etalase dokumentasi publik satu pintu yang merangkum arsip foto kegiatan, sorotan media sosial resmi, dan karya video di lingkungan Lembaga Pemasyarakatan Perempuan Kelas IIA Semarang secara rapi dan terstruktur.',
                'group' => 'about',
            ],
            'about_credit' => [
                'value' => 'Dikelola oleh Tim Dokumentasi & Humas Lapas Perempuan Semarang',
                'group' => 'about',
            ],
            'about_publication_notice' => [
                'value' => 'Seluruh foto dan video yang ditayangkan telah melalui proses kurasi dan persetujuan izin publikasi dengan tetap menghormati privasi Warga Binaan Pemasyarakatan (WBP) serta menjaga keamanan informasi fasilitas pemasyarakatan.',
                'group' => 'about',
            ],
            'about_image_path' => [
                'value' => null,
                'group' => 'about',
            ],

            // Grup: social (Kanal Instagram & Analitik Klik Fase 2)
            'instagram_handle' => [
                'value' => '@lapasperempuansemarang',
                'group' => 'social',
            ],
            'instagram_url' => [
                'value' => 'https://www.instagram.com/lapasperempuansemarang/',
                'group' => 'social',
            ],
            'instagram_section_title' => [
                'value' => 'Berita Lapas Perempuan Semarang',
                'group' => 'social',
            ],
            'instagram_section_description' => [
                'value' => 'Kurasi unggahan terbaru dari kanal resmi @lapasperempuansemarang seputar kegiatan pembinaan, karya warga binaan, dan informasi publik.',
                'group' => 'social',
            ],
            'instagram_profile_clicks' => [
                'value' => '0',
                'group' => 'social',
            ],

            // Grup: contact (Kontak Admin, Disclaimer & Hak Cipta Footer)
            'contact_email' => [
                'value' => 'humas@lapasperempuansemarang.id',
                'group' => 'contact',
            ],
            'contact_whatsapp' => [
                'value' => '',
                'group' => 'contact',
            ],
            'contact_address' => [
                'value' => 'Jl. Mgr. Sugiyopranoto No. 59, Bulustalan, Semarang Selatan, Kota Semarang, Jawa Tengah',
                'group' => 'contact',
            ],
            'footer_disclaimer' => [
                'value' => 'Portal dokumentasi visual kegiatan Lapas Perempuan Semarang. Seluruh konten publik ditayangkan sesuai persetujuan dan etika publikasi pemasyarakatan.',
                'group' => 'contact',
            ],
            'footer_copyright' => [
                'value' => '© 2026 Portal Dokumentasi Lapas Perempuan Semarang. Seluruh hak cipta dilindungi.',
                'group' => 'contact',
            ],

            // Grup: seo (Meta Tag & Open Graph Default)
            'seo_meta_title' => [
                'value' => 'Portal Dokumentasi Publik — Lapas Perempuan Semarang',
                'group' => 'seo',
            ],
            'seo_meta_description' => [
                'value' => 'Arsip dokumentasi foto acara, sorotan Instagram @lapasperempuansemarang, dan galeri karya video kegiatan pembinaan Lapas Perempuan Semarang.',
                'group' => 'seo',
            ],
            'seo_og_image_path' => [
                'value' => null,
                'group' => 'seo',
            ],

            // Grup: media (Pengaturan Watermark Opsional Fase 2)
            'watermark_enabled' => [
                'value' => '0',
                'group' => 'media',
            ],
            'watermark_text' => [
                'value' => 'Dokumentasi © Lapas Perempuan Semarang',
                'group' => 'media',
            ],
        ];
    }

    /**
     * Isi seluruh key default site_settings secara idempoten tanpa menimpa nilai yang telah diubah admin.
     */
    public function run(): void
    {
        foreach (self::defaults() as $key => $config) {
            SiteSetting::query()->firstOrCreate(
                ['key' => $key],
                [
                    'value' => $config['value'],
                    'group' => $config['group'],
                ]
            );
        }

        app(SiteSettingService::class)->clearCache();
    }
}
