<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Rules\InstagramUrl;
use App\Rules\ValidRasterImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSiteSettingsRequest extends FormRequest
{
    /**
     * Daftar ID tab resmi pada halaman Pengaturan Situs.
     *
     * @var list<string>
     */
    public const VALID_TABS = [
        'hero',
        'home_sections',
        'stats',
        'about',
        'social_contact',
        'seo_media',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $trimString = fn (string $key): string => is_string($this->input($key)) ? trim($this->input($key)) : '';
        $trimNullable = static function (mixed $value): ?string {
            if (! is_string($value)) {
                return null;
            }
            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        };

        $instagramHandle = $trimString('instagram_handle');
        if ($instagramHandle !== '' && ! str_starts_with($instagramHandle, '@')) {
            $instagramHandle = '@'.$instagramHandle;
        }

        $activeTab = strtolower($trimString('active_tab'));
        if (! in_array($activeTab, self::VALID_TABS, true)) {
            $activeTab = 'hero';
        }

        $normalizeManualStat = function (string $key): mixed {
            $value = $this->input($key);

            return ($value === null || (is_string($value) && trim($value) === '')) ? '0' : $value;
        };

        $this->merge([
            'active_tab' => $activeTab,

            // Tab 1 — Identitas & Hero
            'site_name' => $trimString('site_name'),
            'site_tagline' => $trimNullable($this->input('site_tagline')),
            'hero_title' => $trimString('hero_title'),
            'hero_subtitle' => $trimNullable($this->input('hero_subtitle')),
            'hero_cta_primary_label' => $trimString('hero_cta_primary_label'),
            'hero_cta_secondary_label' => $trimString('hero_cta_secondary_label'),
            'gallery_section_title' => $trimString('gallery_section_title'),
            'gallery_section_subtitle' => $trimNullable($this->input('gallery_section_subtitle')),
            'video_section_title' => $trimString('video_section_title'),
            'video_section_subtitle' => $trimNullable($this->input('video_section_subtitle')),
            'remove_site_logo' => $this->boolean('remove_site_logo'),
            'remove_hero_image' => $this->boolean('remove_hero_image'),
            'remove_hero_collage_image_2' => $this->boolean('remove_hero_collage_image_2'),
            'remove_hero_collage_image_3' => $this->boolean('remove_hero_collage_image_3'),

            // Tab 2 — Pita Statistik
            'stats_mode' => strtolower($trimString('stats_mode')) ?: 'auto',
            'stats_albums_label' => $trimString('stats_albums_label'),
            'stats_albums_manual' => $normalizeManualStat('stats_albums_manual'),
            'stats_photos_label' => $trimString('stats_photos_label'),
            'stats_photos_manual' => $normalizeManualStat('stats_photos_manual'),
            'stats_videos_label' => $trimString('stats_videos_label'),
            'stats_videos_manual' => $normalizeManualStat('stats_videos_manual'),

            // Tab 3 — Tentang & Etika Publikasi
            'about_title' => $trimString('about_title'),
            'about_description' => $trimString('about_description'),
            'about_credit' => $trimNullable($this->input('about_credit')),
            'about_publication_notice' => $trimString('about_publication_notice'),
            'remove_about_image' => $this->boolean('remove_about_image'),

            // Tab 4 — Sosial Media & Kontak Footer
            'instagram_handle' => $instagramHandle,
            'instagram_url' => $trimString('instagram_url'),
            'instagram_section_title' => $trimString('instagram_section_title'),
            'instagram_section_description' => $trimNullable($this->input('instagram_section_description')),
            'contact_email' => $trimNullable($this->input('contact_email')),
            'contact_whatsapp' => $trimNullable($this->input('contact_whatsapp')),
            'contact_address' => $trimNullable($this->input('contact_address')),
            'footer_copyright' => $trimString('footer_copyright'),
            'footer_disclaimer' => $trimNullable($this->input('footer_disclaimer')),

            // Tab 5 — SEO & Media
            'seo_meta_title' => $trimString('seo_meta_title'),
            'seo_meta_description' => $trimNullable($this->input('seo_meta_description')),
            'remove_seo_og_image' => $this->boolean('remove_seo_og_image'),
            'watermark_enabled' => $this->boolean('watermark_enabled'),
            'watermark_text' => $trimNullable($this->input('watermark_text')),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $allowedMimes = implode(',', (array) config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif']));
        $maxUploadKb = max(1, (int) config('media.max_upload_kb', 20480));
        $imageRules = ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxUploadKb}", new ValidRasterImage];

        return [
            'active_tab' => ['required', Rule::in(self::VALID_TABS)],

            // Tab 1 — Identitas & Hero
            'site_name' => ['required', 'string', 'max:160'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'hero_title' => ['required', 'string', 'max:200'],
            'hero_subtitle' => ['nullable', 'string', 'max:1000'],
            'hero_cta_primary_label' => ['required', 'string', 'max:60'],
            'hero_cta_secondary_label' => ['required', 'string', 'max:60'],
            'gallery_section_title' => ['required', 'string', 'max:120'],
            'gallery_section_subtitle' => ['nullable', 'string', 'max:300'],
            'video_section_title' => ['required', 'string', 'max:120'],
            'video_section_subtitle' => ['nullable', 'string', 'max:300'],
            'site_logo' => $imageRules,
            'hero_image' => $imageRules,
            'hero_collage_image_2' => $imageRules,
            'hero_collage_image_3' => $imageRules,
            'remove_site_logo' => ['boolean'],
            'remove_hero_image' => ['boolean'],
            'remove_hero_collage_image_2' => ['boolean'],
            'remove_hero_collage_image_3' => ['boolean'],

            // Tab 2 — Pita Statistik
            'stats_mode' => ['required', Rule::in(['auto', 'manual'])],
            'stats_albums_label' => ['required', 'string', 'max:60'],
            'stats_albums_manual' => ['required', 'integer', 'min:0', 'max:9999999'],
            'stats_photos_label' => ['required', 'string', 'max:60'],
            'stats_photos_manual' => ['required', 'integer', 'min:0', 'max:9999999'],
            'stats_videos_label' => ['required', 'string', 'max:60'],
            'stats_videos_manual' => ['required', 'integer', 'min:0', 'max:9999999'],

            // Tab 3 — Tentang & Etika Publikasi
            'about_title' => ['required', 'string', 'max:160'],
            'about_description' => ['required', 'string', 'max:4000'],
            'about_credit' => ['nullable', 'string', 'max:255'],
            'about_publication_notice' => ['required', 'string', 'max:2000'],
            'about_image' => $imageRules,
            'remove_about_image' => ['boolean'],

            // Tab 4 — Sosial Media & Kontak Footer
            'instagram_handle' => ['required', 'string', 'max:80', 'regex:/^@[A-Za-z0-9._]+$/'],
            'instagram_url' => ['required', 'string', 'max:500', new InstagramUrl(requirePostPath: false)],
            'instagram_section_title' => ['required', 'string', 'max:120'],
            'instagram_section_description' => ['nullable', 'string', 'max:300'],
            'contact_email' => ['nullable', 'email:rfc', 'max:160'],
            'contact_whatsapp' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{6,40}$/'],
            'contact_address' => ['nullable', 'string', 'max:400'],
            'footer_copyright' => ['required', 'string', 'max:200'],
            'footer_disclaimer' => ['nullable', 'string', 'max:1000'],

            // Tab 5 — SEO & Media
            'seo_meta_title' => ['required', 'string', 'max:160'],
            'seo_meta_description' => ['nullable', 'string', 'max:320'],
            'seo_og_image' => $imageRules,
            'remove_seo_og_image' => ['boolean'],
            'watermark_enabled' => ['required', 'boolean'],
            'watermark_text' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * Pastikan teks watermark diisi apabila admin mengaktifkan fitur watermark Fase 2.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->boolean('watermark_enabled') && trim((string) $this->input('watermark_text', '')) === '') {
                    $validator->errors()->add(
                        'watermark_text',
                        'Teks watermark wajib diisi apabila fitur watermark foto diaktifkan.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = (int) round(((int) config('media.max_upload_kb', 20480)) / 1024);

        return [
            'site_name.required' => 'Nama website wajib diisi.',
            'site_name.max' => 'Nama website maksimal 160 karakter.',
            'site_tagline.max' => 'Tagline situs maksimal 255 karakter.',
            'hero_title.required' => 'Judul Hero wajib diisi.',
            'hero_title.max' => 'Judul Hero maksimal 200 karakter.',
            'hero_subtitle.max' => 'Subjudul Hero maksimal 1000 karakter.',
            'hero_cta_primary_label.required' => 'Label tombol CTA primer wajib diisi.',
            'hero_cta_primary_label.max' => 'Label tombol CTA primer maksimal 60 karakter.',
            'hero_cta_secondary_label.required' => 'Label tombol CTA sekunder wajib diisi.',
            'hero_cta_secondary_label.max' => 'Label tombol CTA sekunder maksimal 60 karakter.',
            'gallery_section_title.required' => 'Judul section Dokumentasi wajib diisi.',
            'gallery_section_title.max' => 'Judul section Dokumentasi maksimal 120 karakter.',
            'gallery_section_subtitle.max' => 'Subjudul section Dokumentasi maksimal 300 karakter.',
            'video_section_title.required' => 'Judul section Video wajib diisi.',
            'video_section_title.max' => 'Judul section Video maksimal 120 karakter.',
            'video_section_subtitle.max' => 'Subjudul section Video maksimal 300 karakter.',

            'stats_mode.required' => 'Mode statistik wajib dipilih.',
            'stats_mode.in' => 'Mode statistik harus berupa Otomatis (auto) atau Manual Override (manual).',
            'stats_albums_label.required' => 'Label statistik album wajib diisi.',
            'stats_albums_manual.integer' => 'Nilai override jumlah album harus berupa angka bulat.',
            'stats_albums_manual.min' => 'Nilai override jumlah album tidak boleh negatif.',
            'stats_photos_label.required' => 'Label statistik foto wajib diisi.',
            'stats_photos_manual.integer' => 'Nilai override jumlah foto harus berupa angka bulat.',
            'stats_photos_manual.min' => 'Nilai override jumlah foto tidak boleh negatif.',
            'stats_videos_label.required' => 'Label statistik video wajib diisi.',
            'stats_videos_manual.integer' => 'Nilai override jumlah video harus berupa angka bulat.',
            'stats_videos_manual.min' => 'Nilai override jumlah video tidak boleh negatif.',

            'about_title.required' => 'Judul bagian Tentang wajib diisi.',
            'about_description.required' => 'Deskripsi tujuan website wajib diisi.',
            'about_publication_notice.required' => 'Pernyataan status situs & catatan izin publikasi wajib diisi.',

            'instagram_handle.required' => 'Handle Instagram resmi wajib diisi.',
            'instagram_handle.regex' => 'Format handle Instagram tidak valid (contoh: @lapasperempuansemarang).',
            'instagram_url.required' => 'URL profil Instagram resmi wajib diisi.',
            'instagram_section_title.required' => 'Judul section Berita wajib diisi.',
            'instagram_section_title.max' => 'Judul section Berita maksimal 120 karakter.',
            'instagram_section_description.max' => 'Subjudul section Berita maksimal 300 karakter.',
            'contact_email.email' => 'Format alamat email kontak tidak valid.',
            'contact_whatsapp.regex' => 'Format nomor WhatsApp hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'footer_copyright.required' => 'Teks hak cipta footer wajib diisi.',

            'seo_meta_title.required' => 'Default SEO meta title wajib diisi.',
            'seo_meta_title.max' => 'Default SEO meta title maksimal 160 karakter.',
            'seo_meta_description.max' => 'Default SEO meta description maksimal 320 karakter.',
            'watermark_text.max' => 'Teks watermark maksimal 120 karakter.',

            'site_logo.image' => 'Logo situs harus berupa file gambar yang valid.',
            'site_logo.mimes' => 'Logo situs hanya mendukung JPG, JPEG, PNG, WebP, atau HEIC.',
            'site_logo.max' => "Ukuran logo situs maksimal {$maxMb} MB.",
            'hero_image.image' => 'Gambar Hero utama harus berupa file gambar yang valid.',
            'hero_image.mimes' => 'Gambar Hero utama hanya mendukung JPG, JPEG, PNG, WebP, atau HEIC.',
            'hero_image.max' => "Ukuran gambar Hero utama maksimal {$maxMb} MB.",
            'hero_collage_image_2.image' => 'Foto kolase Hero 2 harus berupa file gambar yang valid.',
            'hero_collage_image_2.mimes' => 'Foto kolase Hero 2 hanya mendukung JPG, JPEG, PNG, WebP, atau HEIC.',
            'hero_collage_image_2.max' => "Ukuran foto kolase Hero 2 maksimal {$maxMb} MB.",
            'hero_collage_image_3.image' => 'Foto kolase Hero 3 harus berupa file gambar yang valid.',
            'hero_collage_image_3.mimes' => 'Foto kolase Hero 3 hanya mendukung JPG, JPEG, PNG, WebP, atau HEIC.',
            'hero_collage_image_3.max' => "Ukuran foto kolase Hero 3 maksimal {$maxMb} MB.",
            'about_image.image' => 'Foto bagian Tentang harus berupa file gambar yang valid.',
            'about_image.mimes' => 'Foto bagian Tentang hanya mendukung JPG, JPEG, PNG, WebP, atau HEIC.',
            'about_image.max' => "Ukuran foto bagian Tentang maksimal {$maxMb} MB.",
            'seo_og_image.image' => 'Gambar default Open Graph (og:image) harus berupa file gambar yang valid.',
            'seo_og_image.mimes' => 'Gambar default Open Graph hanya mendukung JPG, JPEG, PNG, WebP, atau HEIC.',
            'seo_og_image.max' => "Ukuran gambar default Open Graph maksimal {$maxMb} MB.",
        ];
    }
}
