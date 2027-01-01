@extends('layouts.admin')

@section('page_title', 'Pengaturan Situs')
@section('page_subtitle', 'Identitas portal, Hero, Section Beranda, statistik, Tentang, sosial media, footer, dan SEO.')

@section('header_actions')
    <button
        type="button"
        @click="$dispatch('open-confirm-modal', {
            name: 'reset-settings',
            action: @js(route('admin.settings.reset')),
            method: 'POST',
            title: 'Reset Pengaturan Teks ke Default?',
            message: 'Seluruh teks Hero, label statistik, Tentang, kontak, footer, SEO, dan teks watermark akan dikembalikan ke nilai bawaan. Gambar yang telah diunggah dan statistik klik Instagram tetap dipertahankan.',
            confirmText: 'Ya, Reset Teks Default',
            variant: 'primary',
        })"
        class="admin-glass-pill-btn inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 text-[13.5px] font-medium text-navy-900 cursor-pointer"
    >
        Reset Teks
    </button>
@endsection

@section('content')
    @php
        $tabsMeta = [
            [
                'id' => 'hero',
                'label' => 'Identitas & Hero',
                'fields' => [
                    'site_name', 'site_tagline', 'site_logo', 'hero_title', 'hero_subtitle',
                    'hero_cta_primary_label', 'hero_cta_secondary_label',
                    'hero_image', 'hero_collage_image_2', 'hero_collage_image_3',
                ],
            ],
            [
                'id' => 'home_sections',
                'label' => 'Section Beranda',
                'fields' => [
                    'gallery_section_title', 'gallery_section_subtitle',
                    'instagram_section_title', 'instagram_section_description',
                    'video_section_title', 'video_section_subtitle',
                ],
            ],
            [
                'id' => 'stats',
                'label' => 'Pita Statistik',
                'fields' => [
                    'stats_mode',
                    'stats_albums_label', 'stats_albums_manual',
                    'stats_photos_label', 'stats_photos_manual',
                    'stats_videos_label', 'stats_videos_manual',
                ],
            ],
            [
                'id' => 'about',
                'label' => 'Tentang & Etika',
                'fields' => [
                    'about_title', 'about_description', 'about_credit',
                    'about_publication_notice', 'about_image',
                ],
            ],
            [
                'id' => 'social_contact',
                'label' => 'Sosial & Footer',
                'fields' => [
                    'instagram_handle', 'instagram_url',
                    'contact_email', 'contact_whatsapp', 'contact_address',
                    'footer_copyright', 'footer_disclaimer',
                ],
            ],
            [
                'id' => 'seo_media',
                'label' => 'SEO & Media',
                'fields' => [
                    'seo_meta_title', 'seo_meta_description', 'seo_og_image',
                    'watermark_enabled', 'watermark_text',
                ],
            ],
        ];

        $tabIds = array_column($tabsMeta, 'id');
        $tabErrorCounts = [];
        $firstErrorTab = null;

        foreach ($tabsMeta as $tab) {
            $count = 0;
            foreach ($tab['fields'] as $fieldName) {
                if ($errors->has($fieldName)) {
                    $count++;
                }
            }
            $tabErrorCounts[$tab['id']] = $count;
            if ($count > 0 && $firstErrorTab === null) {
                $firstErrorTab = $tab['id'];
            }
        }

        $requestedTab = (string) old('active_tab', (string) session('active_tab', 'hero'));
        if ($firstErrorTab !== null) {
            $initialTab = $firstErrorTab;
        } elseif (in_array($requestedTab, $tabIds, true)) {
            $initialTab = $requestedTab;
        } else {
            $initialTab = 'hero';
        }

        $initialStatsMode = (string) old('stats_mode', $settings['stats_mode'] ?? 'auto');
        if (! in_array($initialStatsMode, ['auto', 'manual'], true)) {
            $initialStatsMode = 'auto';
        }

        $initialGallerySectionTitle = (string) old('gallery_section_title', $settings['gallery_section_title'] ?? '');
        $initialGallerySectionSubtitle = (string) old('gallery_section_subtitle', $settings['gallery_section_subtitle'] ?? '');
        $initialInstagramSectionTitle = (string) old('instagram_section_title', $settings['instagram_section_title'] ?? '');
        $initialInstagramSectionDescription = (string) old('instagram_section_description', $settings['instagram_section_description'] ?? '');
        $initialVideoSectionTitle = (string) old('video_section_title', $settings['video_section_title'] ?? '');
        $initialVideoSectionSubtitle = (string) old('video_section_subtitle', $settings['video_section_subtitle'] ?? '');
        $initialSeoMetaTitle = (string) old('seo_meta_title', $settings['seo_meta_title'] ?? '');
        $initialSeoMetaDescription = (string) old('seo_meta_description', $settings['seo_meta_description'] ?? '');
        $initialWatermarkEnabled = filter_var(
            old('watermark_enabled', ($settings['watermark_enabled'] ?? '0') === '1'),
            FILTER_VALIDATE_BOOLEAN
        );
    @endphp

    <div class="space-y-5">
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true" class="rounded-[14px]">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true" class="rounded-[14px]">
                {{ session('error') }}
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert type="error" class="rounded-[14px]">
                Periksa kembali kolom yang ditandai merah pada tab terkait.
            </x-alert>
        @endif

        <form
            method="POST"
            action="{{ route('admin.settings.update') }}"
            enctype="multipart/form-data"
            novalidate
            x-data="editorialSettingsTabs(@js([
                'tabs' => $tabIds,
                'initialTab' => $initialTab,
                'statsMode' => $initialStatsMode,
                'gallerySectionTitle' => $initialGallerySectionTitle,
                'gallerySectionSubtitle' => $initialGallerySectionSubtitle,
                'instagramSectionTitle' => $initialInstagramSectionTitle,
                'instagramSectionDescription' => $initialInstagramSectionDescription,
                'videoSectionTitle' => $initialVideoSectionTitle,
                'videoSectionSubtitle' => $initialVideoSectionSubtitle,
                'seoMetaTitle' => $initialSeoMetaTitle,
                'seoMetaDescription' => $initialSeoMetaDescription,
                'watermarkEnabled' => $initialWatermarkEnabled,
            ]))"
            class="space-y-6"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="active_tab" :value="activeTab">

            {{-- Navigasi Tab (Floating Liquid Glass Capsule Track) --}}
            <div class="admin-tab-track p-1.5 overflow-x-auto editorial-pill-scroll">
                <div
                    role="tablist"
                    aria-label="Kategori Pengaturan Situs"
                    aria-orientation="horizontal"
                    class="flex items-center gap-1 min-w-max"
                >
                    @foreach ($tabsMeta as $index => $tab)
                        @php
                            $errCount = $tabErrorCounts[$tab['id']] ?? 0;
                        @endphp
                        <button
                            type="button"
                            id="settings-tab-{{ $tab['id'] }}"
                            x-ref="tab_{{ $tab['id'] }}"
                            role="tab"
                            :aria-selected="(activeTab === '{{ $tab['id'] }}').toString()"
                            aria-controls="settings-panel-{{ $tab['id'] }}"
                            :tabindex="activeTab === '{{ $tab['id'] }}' ? 0 : -1"
                            @click="selectTab('{{ $tab['id'] }}')"
                            @keydown="handleTabKeydown($event, {{ $index }})"
                            :class="activeTab === '{{ $tab['id'] }}'
                                ? 'admin-tab-pill-active'
                                : 'text-slate-600 hover:bg-white/65 hover:text-navy-950'"
                            class="inline-flex items-center gap-2 min-h-[40px] px-4.5 py-1.5 rounded-full text-[13.5px] font-medium whitespace-nowrap transition-colors duration-150 cursor-pointer"
                        >
                            <span>{{ $tab['label'] }}</span>

                            @if ($errCount > 0)
                                <span
                                    :class="activeTab === '{{ $tab['id'] }}' ? 'bg-red-500 text-white' : 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20'"
                                    class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full px-1.5 text-[11px] font-semibold tabular-nums"
                                    aria-label="{{ $errCount }} kesalahan validasi"
                                >
                                    {{ $errCount }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- TAB 1: IDENTITAS & HERO --}}
            <section
                id="settings-panel-hero"
                role="tabpanel"
                aria-labelledby="settings-tab-hero"
                tabindex="0"
                x-show="activeTab === 'hero'"
                class="space-y-6 focus:outline-none"
            >
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start">
                    <div class="lg:col-span-4 space-y-1 pt-1">
                        <h2 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Identitas &amp; Hero
                        </h2>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Nama portal, logo, tajuk utama, dan tombol CTA di layar pertama.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <x-form-input
                                name="site_name"
                                label="Nama Website"
                                :value="$settings['site_name'] ?? ''"
                                maxlength="160"
                                placeholder="Portal Dokumentasi Lapas Perempuan Semarang"
                                :required="true"
                            />

                            <x-form-input
                                name="site_tagline"
                                label="Tagline"
                                :value="$settings['site_tagline'] ?? ''"
                                maxlength="255"
                                placeholder="Dokumentasi Kegiatan Pembinaan"
                            />
                        </div>

                        @include('admin.settings._image-field', [
                            'name' => 'site_logo',
                            'removeField' => 'remove_site_logo',
                            'label' => 'Logo Situs',
                            'hint' => 'Dipakai di header, footer, admin, dan login.',
                            'currentUrl' => $imageUrls['site_logo'] ?? asset('images/logo-lapas-perempuan-admin.webp'),
                            'allowRemove' => filled($imageUrls['site_logo'] ?? null),
                            'aspectClass' => 'aspect-[16/10]',
                            'fitClass' => 'object-contain p-2',
                            'previewContainerClass' => 'bg-white',
                            'maxUploadKb' => $maxUploadKb,
                        ])

                        <div class="pt-4 border-t border-navy-900/[0.07] space-y-5">
                            <x-form-input
                                name="hero_title"
                                label="Judul Hero"
                                :value="$settings['hero_title'] ?? ''"
                                maxlength="200"
                                placeholder="Dokumentasi Visual Kegiatan Lapas Perempuan Semarang"
                                :required="true"
                            />

                            <x-form-textarea
                                name="hero_subtitle"
                                label="Subjudul Hero"
                                :value="$settings['hero_subtitle'] ?? ''"
                                :rows="3"
                                maxlength="1000"
                            />

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <x-form-input
                                    name="hero_cta_primary_label"
                                    label="Tombol CTA Primer"
                                    :value="$settings['hero_cta_primary_label'] ?? ''"
                                    maxlength="60"
                                    placeholder="Lihat Dokumentasi Foto"
                                    hint="Mengarah ke /galeri."
                                    :required="true"
                                />

                                <x-form-input
                                    name="hero_cta_secondary_label"
                                    label="Tombol CTA Sekunder"
                                    :value="$settings['hero_cta_secondary_label'] ?? ''"
                                    maxlength="60"
                                    placeholder="Tonton Galeri Video"
                                    hint="Mengarah ke /video."
                                    :required="true"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start pt-6 border-t border-navy-900/[0.07]">
                    <div class="lg:col-span-4 space-y-1 pt-1">
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Visual &amp; Kolase Hero
                        </h3>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Foto utama dan maksimal dua foto kolase pendukung.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-4">
                        @include('admin.settings._image-field', [
                            'name' => 'hero_image',
                            'removeField' => 'remove_hero_image',
                            'label' => 'Gambar Hero Utama',
                            'hint' => 'Disarankan rasio 16:9 atau 4:3.',
                            'currentUrl' => $imageUrls['hero_image'] ?? null,
                            'aspectClass' => 'aspect-video-stage',
                            'maxUploadKb' => $maxUploadKb,
                        ])

                        @include('admin.settings._image-field', [
                            'name' => 'hero_collage_image_2',
                            'removeField' => 'remove_hero_collage_image_2',
                            'label' => 'Kolase Hero 2 (Opsional)',
                            'hint' => 'Foto pendukung kedua.',
                            'currentUrl' => $imageUrls['hero_collage_image_2'] ?? null,
                            'aspectClass' => 'aspect-editorial-card',
                            'maxUploadKb' => $maxUploadKb,
                        ])

                        @include('admin.settings._image-field', [
                            'name' => 'hero_collage_image_3',
                            'removeField' => 'remove_hero_collage_image_3',
                            'label' => 'Kolase Hero 3 (Opsional)',
                            'hint' => 'Foto pendukung ketiga.',
                            'currentUrl' => $imageUrls['hero_collage_image_3'] ?? null,
                            'aspectClass' => 'aspect-editorial-card',
                            'maxUploadKb' => $maxUploadKb,
                        ])
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start pt-6 border-t border-navy-900/[0.07]">
                    <div class="lg:col-span-4 space-y-1 pt-1">
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Tajuk Section Beranda
                        </h3>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Judul dan subjudul Section Dokumentasi, Berita, dan Video dikelola terpusat di tab khusus.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Ubah, kosongkan subjudul, atau reset default judul section langsung dari tab <strong class="font-semibold text-navy-950">Section Beranda</strong>.
                        </p>
                        <button
                            type="button"
                            @click="selectTab('home_sections', true)"
                            class="admin-glass-pill-btn shrink-0 inline-flex items-center justify-center min-h-[38px] px-4 py-1.5 text-[13px] font-medium text-navy-900 cursor-pointer"
                        >
                            Buka Section Beranda
                        </button>
                    </div>
                </div>
            </section>

            {{-- TAB 2: SECTION BERANDA (DOKUMENTASI, BERITA, VIDEO) --}}
            <section
                id="settings-panel-home_sections"
                role="tabpanel"
                aria-labelledby="settings-tab-home_sections"
                tabindex="0"
                x-show="activeTab === 'home_sections'"
                x-cloak
                class="space-y-6 focus:outline-none"
            >
                <div class="admin-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1 min-w-0">
                        <h2 class="text-[16px] font-semibold text-navy-950 tracking-tight">
                            Judul &amp; Subjudul Section Beranda
                        </h2>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Kelola tajuk tiga section utama di halaman beranda sekaligus halaman arsip terkait. Perubahan langsung diterapkan di beranda setelah disimpan.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="$dispatch('open-confirm-modal', {
                            name: 'reset-settings',
                            action: @js(route('admin.settings.reset', ['scope' => 'home_sections'])),
                            method: 'POST',
                            title: 'Reset Default Ketiga Section Beranda?',
                            message: 'Judul dan subjudul Section Dokumentasi, Section Berita, dan Section Video akan dikembalikan ke nilai bawaan awal.',
                            confirmText: 'Ya, Reset Default',
                            variant: 'primary',
                        })"
                        class="admin-glass-pill-btn shrink-0 inline-flex items-center justify-center min-h-[38px] px-4 py-1.5 text-[13px] font-medium text-navy-900 cursor-pointer"
                    >
                        Reset Default Semua
                    </button>
                </div>

                {{-- Kartu 1: Section Dokumentasi --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start">
                    <div class="lg:col-span-4 space-y-2 pt-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                                Section Dokumentasi
                            </h3>
                            <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[11.5px] font-medium text-navy-800">
                                Beranda &amp; /galeri
                            </span>
                        </div>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Menampilkan judul dan deskripsi pengantar pada etalase dokumentasi foto kegiatan.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <div class="flex items-center justify-between gap-3 pb-3 border-b border-navy-900/[0.07]">
                            <span class="text-[12.5px] font-medium text-slate-500">
                                Tampil langsung di Section Dokumentasi Beranda
                            </span>
                            <button
                                type="button"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'reset-settings',
                                    action: @js(route('admin.settings.reset', ['scope' => 'documentation'])),
                                    method: 'POST',
                                    title: 'Reset Default Section Dokumentasi?',
                                    message: 'Judul dan subjudul Section Dokumentasi akan dikembalikan ke nilai bawaan awal.',
                                    confirmText: 'Ya, Reset Section Ini',
                                    variant: 'primary',
                                })"
                                class="text-[12.5px] font-medium text-navy-800 hover:text-navy-950 underline underline-offset-2 cursor-pointer"
                            >
                                Reset Default
                            </button>
                        </div>

                        <div class="space-y-1.5">
                            <x-form-input
                                name="gallery_section_title"
                                label="Judul Section Dokumentasi"
                                :value="$initialGallerySectionTitle"
                                x-model="gallerySectionTitle"
                                maxlength="120"
                                placeholder="Dokumentasi Lapas Perempuan Semarang"
                                :required="true"
                            />
                            <div class="flex items-center justify-between text-[12px] text-slate-500 tabular-nums">
                                <span>Wajib diisi, maksimal 120 karakter</span>
                                <span x-text="`${gallerySectionTitle.length} / 120`"></span>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12px] text-slate-500">Opsional</span>
                                <button
                                    type="button"
                                    x-show="gallerySectionSubtitle.trim() !== ''"
                                    x-cloak
                                    @click="gallerySectionSubtitle = ''"
                                    class="text-[12px] font-medium text-red-700 hover:text-red-800 underline underline-offset-2 cursor-pointer"
                                >
                                    Kosongkan Subjudul
                                </button>
                            </div>
                            <x-form-textarea
                                name="gallery_section_subtitle"
                                label="Subjudul Section Dokumentasi"
                                :value="$initialGallerySectionSubtitle"
                                x-model="gallerySectionSubtitle"
                                :rows="2"
                                maxlength="300"
                                hint="Kosongkan subjudul jika tidak ingin menampilkannya di beranda."
                            />
                            <div class="flex items-center justify-end text-[12px] text-slate-500 tabular-nums">
                                <span x-text="`${gallerySectionSubtitle.length} / 300`"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kartu 2: Section Berita --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start pt-6 border-t border-navy-900/[0.07]">
                    <div class="lg:col-span-4 space-y-2 pt-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                                Section Berita
                            </h3>
                            <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[11.5px] font-medium text-navy-800">
                                Beranda &amp; /instagram
                            </span>
                        </div>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Menampilkan judul dan subjudul opsional pada section Berita / Sorotan Instagram resmi.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <div class="flex items-center justify-between gap-3 pb-3 border-b border-navy-900/[0.07]">
                            <span class="text-[12.5px] font-medium text-slate-500">
                                Tampil langsung di Section Berita Beranda
                            </span>
                            <button
                                type="button"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'reset-settings',
                                    action: @js(route('admin.settings.reset', ['scope' => 'news'])),
                                    method: 'POST',
                                    title: 'Reset Default Section Berita?',
                                    message: 'Judul Section Berita akan dikembalikan ke bawaan dan subjudul dikosongkan sesuai default.',
                                    confirmText: 'Ya, Reset Section Ini',
                                    variant: 'primary',
                                })"
                                class="text-[12.5px] font-medium text-navy-800 hover:text-navy-950 underline underline-offset-2 cursor-pointer"
                            >
                                Reset Default
                            </button>
                        </div>

                        <div class="space-y-1.5">
                            <x-form-input
                                name="instagram_section_title"
                                label="Judul Section Berita"
                                :value="$initialInstagramSectionTitle"
                                x-model="instagramSectionTitle"
                                maxlength="120"
                                placeholder="Berita Lapas Perempuan Semarang"
                                :required="true"
                            />
                            <div class="flex items-center justify-between text-[12px] text-slate-500 tabular-nums">
                                <span>Wajib diisi, maksimal 120 karakter</span>
                                <span x-text="`${instagramSectionTitle.length} / 120`"></span>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12px] text-slate-500">Opsional (bawaan kosong)</span>
                                <button
                                    type="button"
                                    x-show="instagramSectionDescription.trim() !== ''"
                                    x-cloak
                                    @click="instagramSectionDescription = ''"
                                    class="text-[12px] font-medium text-red-700 hover:text-red-800 underline underline-offset-2 cursor-pointer"
                                >
                                    Kosongkan Subjudul
                                </button>
                            </div>
                            <x-form-textarea
                                name="instagram_section_description"
                                label="Subjudul Section Berita"
                                :value="$initialInstagramSectionDescription"
                                x-model="instagramSectionDescription"
                                :rows="2"
                                maxlength="300"
                                hint="Kosongkan subjudul jika tidak ingin menampilkannya di beranda (tidak meninggalkan ruang kosong)."
                            />
                            <div class="flex items-center justify-end text-[12px] text-slate-500 tabular-nums">
                                <span x-text="`${instagramSectionDescription.length} / 300`"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kartu 3: Section Video --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start pt-6 border-t border-navy-900/[0.07]">
                    <div class="lg:col-span-4 space-y-2 pt-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                                Section Video
                            </h3>
                            <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[11.5px] font-medium text-navy-800">
                                Beranda &amp; /video
                            </span>
                        </div>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Menampilkan judul dan deskripsi pengantar pada etalase galeri video kegiatan.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <div class="flex items-center justify-between gap-3 pb-3 border-b border-navy-900/[0.07]">
                            <span class="text-[12.5px] font-medium text-slate-500">
                                Tampil langsung di Section Video Beranda
                            </span>
                            <button
                                type="button"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'reset-settings',
                                    action: @js(route('admin.settings.reset', ['scope' => 'video'])),
                                    method: 'POST',
                                    title: 'Reset Default Section Video?',
                                    message: 'Judul dan subjudul Section Video akan dikembalikan ke nilai bawaan awal.',
                                    confirmText: 'Ya, Reset Section Ini',
                                    variant: 'primary',
                                })"
                                class="text-[12.5px] font-medium text-navy-800 hover:text-navy-950 underline underline-offset-2 cursor-pointer"
                            >
                                Reset Default
                            </button>
                        </div>

                        <div class="space-y-1.5">
                            <x-form-input
                                name="video_section_title"
                                label="Judul Section Video"
                                :value="$initialVideoSectionTitle"
                                x-model="videoSectionTitle"
                                maxlength="120"
                                placeholder="Video Lapas Perempuan Semarang"
                                :required="true"
                            />
                            <div class="flex items-center justify-between text-[12px] text-slate-500 tabular-nums">
                                <span>Wajib diisi, maksimal 120 karakter</span>
                                <span x-text="`${videoSectionTitle.length} / 120`"></span>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12px] text-slate-500">Opsional</span>
                                <button
                                    type="button"
                                    x-show="videoSectionSubtitle.trim() !== ''"
                                    x-cloak
                                    @click="videoSectionSubtitle = ''"
                                    class="text-[12px] font-medium text-red-700 hover:text-red-800 underline underline-offset-2 cursor-pointer"
                                >
                                    Kosongkan Subjudul
                                </button>
                            </div>
                            <x-form-textarea
                                name="video_section_subtitle"
                                label="Subjudul Section Video"
                                :value="$initialVideoSectionSubtitle"
                                x-model="videoSectionSubtitle"
                                :rows="2"
                                maxlength="300"
                                hint="Kosongkan subjudul jika tidak ingin menampilkannya di beranda."
                            />
                            <div class="flex items-center justify-end text-[12px] text-slate-500 tabular-nums">
                                <span x-text="`${videoSectionSubtitle.length} / 300`"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- TAB 2: PITA STATISTIK --}}
            <section
                id="settings-panel-stats"
                role="tabpanel"
                aria-labelledby="settings-tab-stats"
                tabindex="0"
                x-show="activeTab === 'stats'"
                x-cloak
                class="space-y-6 focus:outline-none"
            >
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start">
                    <div class="lg:col-span-4 space-y-1 pt-1">
                        <h2 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Pita Statistik
                        </h2>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Pilih hitungan otomatis dari database atau angka override manual.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-6">
                        <div class="admin-glass-inset p-4 space-y-3">
                            <p class="text-[12.5px] font-medium text-slate-600">
                                Hitungan otomatis saat ini (Publik &amp; lolos izin)
                            </p>
                            <div class="grid grid-cols-3 gap-3">
                                <div class="admin-subcard p-3.5">
                                    <p class="text-[12px] text-slate-500">Dokumentasi</p>
                                    <p class="mt-1 text-[26px] font-semibold text-navy-950 leading-none tabular-nums">
                                        {{ number_format($autoStats['albums'], 0, ',', '.') }}
                                    </p>
                                </div>
                                <div class="admin-subcard p-3.5">
                                    <p class="text-[12px] text-slate-500">Berita</p>
                                    <p class="mt-1 text-[26px] font-semibold text-navy-950 leading-none tabular-nums">
                                        {{ number_format($autoStats['news'], 0, ',', '.') }}
                                    </p>
                                </div>
                                <div class="admin-subcard p-3.5">
                                    <p class="text-[12px] text-slate-500">Video</p>
                                    <p class="mt-1 text-[26px] font-semibold text-navy-950 leading-none tabular-nums">
                                        {{ number_format($autoStats['videos'], 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <fieldset class="space-y-3">
                            <legend class="text-[14px] font-medium text-navy-950">
                                Sumber Angka <span class="text-danger" aria-hidden="true">*</span>
                            </legend>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label
                                    for="stats-mode-auto"
                                    :class="statsMode === 'auto'
                                        ? 'border-navy-700/60 bg-white/90 shadow-[0_0_0_2px_rgba(30,67,110,0.12),inset_0_1px_0_#fff]'
                                        : 'border-navy-900/10 bg-white/55 hover:bg-white/80'"
                                    class="flex items-start gap-3 rounded-[16px] border p-4 cursor-pointer transition-colors"
                                >
                                    <input
                                        id="stats-mode-auto"
                                        name="stats_mode"
                                        type="radio"
                                        value="auto"
                                        x-model="statsMode"
                                        @checked($initialStatsMode === 'auto')
                                        class="mt-1 h-4 w-4 text-navy border-slate-300 focus:ring-navy/30 cursor-pointer"
                                    >
                                    <span>
                                        <span class="block text-[14px] font-semibold text-navy-950">Otomatis</span>
                                        <span class="block mt-0.5 text-[12.5px] text-slate-600">Sinkron dengan database.</span>
                                    </span>
                                </label>

                                <label
                                    for="stats-mode-manual"
                                    :class="statsMode === 'manual'
                                        ? 'border-navy-700/60 bg-white/90 shadow-[0_0_0_2px_rgba(30,67,110,0.12),inset_0_1px_0_#fff]'
                                        : 'border-navy-900/10 bg-white/55 hover:bg-white/80'"
                                    class="flex items-start gap-3 rounded-[16px] border p-4 cursor-pointer transition-colors"
                                >
                                    <input
                                        id="stats-mode-manual"
                                        name="stats_mode"
                                        type="radio"
                                        value="manual"
                                        x-model="statsMode"
                                        @checked($initialStatsMode === 'manual')
                                        class="mt-1 h-4 w-4 text-navy border-slate-300 focus:ring-navy/30 cursor-pointer"
                                    >
                                    <span>
                                        <span class="block text-[14px] font-semibold text-navy-950">Manual</span>
                                        <span class="block mt-0.5 text-[12.5px] text-slate-600">Pakai angka override di bawah.</span>
                                    </span>
                                </label>
                            </div>

                            @error('stats_mode')
                                <p role="alert" class="text-[13px] font-medium text-danger">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div class="pt-4 border-t border-navy-900/[0.07] space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                <x-form-input
                                    name="stats_albums_label"
                                    label="Label Dokumentasi"
                                    :value="$settings['stats_albums_label'] ?? ''"
                                    maxlength="60"
                                    placeholder="Dokumentasi"
                                    :required="true"
                                />

                                <div :class="statsMode === 'manual' ? 'opacity-100' : 'opacity-55'">
                                    <x-form-input
                                        name="stats_albums_manual"
                                        type="number"
                                        label="Override Dokumentasi"
                                        :value="$settings['stats_albums_manual'] ?? '0'"
                                        min="0"
                                        max="9999999"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start pt-4 border-t border-navy-900/[0.05]">
                                <x-form-input
                                    name="stats_photos_label"
                                    label="Label Berita"
                                    :value="$settings['stats_photos_label'] ?? ''"
                                    maxlength="60"
                                    placeholder="Berita"
                                    :required="true"
                                />

                                <div :class="statsMode === 'manual' ? 'opacity-100' : 'opacity-55'">
                                    <x-form-input
                                        name="stats_photos_manual"
                                        type="number"
                                        label="Override Berita"
                                        :value="$settings['stats_photos_manual'] ?? '0'"
                                        min="0"
                                        max="9999999"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start pt-4 border-t border-navy-900/[0.05]">
                                <x-form-input
                                    name="stats_videos_label"
                                    label="Label Video"
                                    :value="$settings['stats_videos_label'] ?? ''"
                                    maxlength="60"
                                    placeholder="Video"
                                    :required="true"
                                />

                                <div :class="statsMode === 'manual' ? 'opacity-100' : 'opacity-55'">
                                    <x-form-input
                                        name="stats_videos_manual"
                                        type="number"
                                        label="Override Video"
                                        :value="$settings['stats_videos_manual'] ?? '0'"
                                        min="0"
                                        max="9999999"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- TAB 3: TENTANG & ETIKA --}}
            <section
                id="settings-panel-about"
                role="tabpanel"
                aria-labelledby="settings-tab-about"
                tabindex="0"
                x-show="activeTab === 'about'"
                x-cloak
                class="space-y-6 focus:outline-none"
            >
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start">
                    <div class="lg:col-span-4 space-y-2.5 pt-1">
                        <div class="space-y-1">
                            <h2 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                                Tentang &amp; Etika Publikasi
                            </h2>
                            <p class="text-[13.5px] text-slate-600 leading-relaxed">
                                Ditampilkan di Beranda dan halaman <code class="font-medium text-navy-800">/tentang</code>.
                            </p>
                        </div>

                        <a
                            href="{{ route('about.index') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-[13px] font-medium text-navy-800 hover:text-navy-950 underline underline-offset-2"
                        >
                            <span>Lihat Halaman Tentang Publik</span>
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                            </svg>
                        </a>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <x-form-input
                            name="about_title"
                            label="Judul Bagian Tentang"
                            :value="$settings['about_title'] ?? ''"
                            maxlength="160"
                            :required="true"
                        />

                        <x-form-textarea
                            name="about_description"
                            label="Deskripsi"
                            :value="$settings['about_description'] ?? ''"
                            :rows="4"
                            maxlength="4000"
                            :required="true"
                        />

                        <x-form-input
                            name="about_credit"
                            label="Kredit Pengelola"
                            :value="$settings['about_credit'] ?? ''"
                            maxlength="255"
                            placeholder="Tim Dokumentasi & Humas Lapas Perempuan Semarang"
                        />

                        <x-form-textarea
                            name="about_publication_notice"
                            label="Catatan Etika &amp; Izin Publikasi"
                            :value="$settings['about_publication_notice'] ?? ''"
                            :rows="4"
                            maxlength="2000"
                            :required="true"
                        />

                        <div class="pt-4 border-t border-navy-900/[0.07]">
                            @include('admin.settings._image-field', [
                                'name' => 'about_image',
                                'removeField' => 'remove_about_image',
                                'label' => 'Foto Bagian Tentang (Opsional)',
                                'hint' => 'Tampil berdampingan dengan narasi Tentang.',
                                'currentUrl' => $imageUrls['about_image'] ?? null,
                                'aspectClass' => 'aspect-editorial-card',
                                'maxUploadKb' => $maxUploadKb,
                            ])
                        </div>
                    </div>
                </div>
            </section>

            {{-- TAB 4: SOSIAL & FOOTER --}}
            <section
                id="settings-panel-social_contact"
                role="tabpanel"
                aria-labelledby="settings-tab-social_contact"
                tabindex="0"
                x-show="activeTab === 'social_contact'"
                x-cloak
                class="space-y-6 focus:outline-none"
            >
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start">
                    <div class="lg:col-span-4 space-y-1 pt-1">
                        <h2 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Instagram Resmi
                        </h2>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Dipakai di header, Beranda, <code class="font-medium text-navy-800">/instagram</code>, <code class="font-medium text-navy-800">/tentang</code>, dan footer.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <x-form-input
                                name="instagram_handle"
                                label="Handle"
                                :value="$settings['instagram_handle'] ?? ''"
                                maxlength="80"
                                placeholder="@lapasperempuansemarang"
                                :required="true"
                            />

                            <x-form-input
                                name="instagram_url"
                                type="url"
                                label="URL Profil"
                                :value="$settings['instagram_url'] ?? ''"
                                maxlength="500"
                                placeholder="https://www.instagram.com/lapasperempuansemarang/"
                                :required="true"
                            />
                        </div>

                        <div class="pt-4 border-t border-navy-900/[0.07] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-[13px] text-slate-600">
                                Judul &amp; subjudul Section Berita dikelola di tab <strong class="font-semibold text-navy-950">Section Beranda</strong>.
                            </p>
                            <button
                                type="button"
                                @click="selectTab('home_sections', true)"
                                class="admin-glass-pill-btn shrink-0 inline-flex items-center justify-center min-h-[36px] px-3.5 py-1 text-[12.5px] font-medium text-navy-900 cursor-pointer"
                            >
                                Atur Judul Section Berita
                            </button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start pt-6 border-t border-navy-900/[0.07]">
                    <div class="lg:col-span-4 space-y-1 pt-1">
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Kontak &amp; Footer
                        </h3>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Kontak admin, hak cipta, dan catatan singkat footer.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <x-form-input
                                name="contact_email"
                                type="email"
                                label="Email (Opsional)"
                                :value="$settings['contact_email'] ?? ''"
                                maxlength="160"
                                placeholder="humas@lapasperempuansemarang.id"
                            />

                            <x-form-input
                                name="contact_whatsapp"
                                type="text"
                                label="WhatsApp (Opsional)"
                                :value="$settings['contact_whatsapp'] ?? ''"
                                maxlength="40"
                                placeholder="+62 812-3456-7890"
                            />
                        </div>

                        <x-form-textarea
                            name="contact_address"
                            label="Alamat (Opsional)"
                            :value="$settings['contact_address'] ?? ''"
                            :rows="2"
                            maxlength="400"
                        />

                        <div class="pt-4 border-t border-navy-900/[0.07] space-y-5">
                            <x-form-input
                                name="footer_copyright"
                                label="Hak Cipta Footer"
                                :value="$settings['footer_copyright'] ?? ''"
                                maxlength="200"
                                :required="true"
                            />

                            <x-form-textarea
                                name="footer_disclaimer"
                                label="Disclaimer Footer"
                                :value="$settings['footer_disclaimer'] ?? ''"
                                :rows="3"
                                maxlength="1000"
                            />
                        </div>
                    </div>
                </div>
            </section>

            {{-- TAB 5: SEO & MEDIA --}}
            <section
                id="settings-panel-seo_media"
                role="tabpanel"
                aria-labelledby="settings-tab-seo_media"
                tabindex="0"
                x-show="activeTab === 'seo_media'"
                x-cloak
                class="space-y-6 focus:outline-none"
            >
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start">
                    <div class="lg:col-span-4 space-y-1 pt-1">
                        <h2 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            SEO &amp; Open Graph
                        </h2>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Judul, deskripsi, dan gambar pratinjau tautan default.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <div class="admin-glass-inset p-4 space-y-0.5">
                            <p class="text-[12px] text-emerald-700 truncate">{{ url('/') }}</p>
                            <p
                                class="text-[15px] font-semibold text-navy-800 leading-snug line-clamp-1"
                                x-text="seoMetaTitle.trim() !== '' ? seoMetaTitle : 'Portal Dokumentasi Lapas Perempuan Semarang'"
                            ></p>
                            <p
                                class="text-[13px] text-slate-600 leading-snug line-clamp-2"
                                x-text="seoMetaDescription.trim() !== '' ? seoMetaDescription : 'Tambahkan deskripsi meta.'"
                            ></p>
                        </div>

                        <div class="space-y-1.5">
                            <x-form-input
                                name="seo_meta_title"
                                label="Meta Title"
                                :value="$initialSeoMetaTitle"
                                x-model="seoMetaTitle"
                                maxlength="160"
                                :required="true"
                            />
                            <div class="flex items-center justify-between text-[12px] text-slate-500 tabular-nums">
                                <span>Ideal 50–65 karakter</span>
                                <span x-text="`${seoMetaTitle.length} / 160`"></span>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <x-form-textarea
                                name="seo_meta_description"
                                label="Meta Description"
                                :value="$initialSeoMetaDescription"
                                x-model="seoMetaDescription"
                                :rows="3"
                                maxlength="320"
                            />
                            <div class="flex items-center justify-between text-[12px] text-slate-500 tabular-nums">
                                <span>Ideal 120–160 karakter</span>
                                <span x-text="`${seoMetaDescription.length} / 320`"></span>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-navy-900/[0.07]">
                            @include('admin.settings._image-field', [
                                'name' => 'seo_og_image',
                                'removeField' => 'remove_seo_og_image',
                                'label' => 'Gambar Open Graph (og:image)',
                                'hint' => 'Disarankan 1200 × 630 px.',
                                'currentUrl' => $imageUrls['seo_og_image'] ?? null,
                                'aspectClass' => 'aspect-video-stage',
                                'maxUploadKb' => $maxUploadKb,
                            ])
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start pt-6 border-t border-navy-900/[0.07]">
                    <div class="lg:col-span-4 space-y-1 pt-1">
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Watermark Foto
                        </h3>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Teks semi-transparan di sudut bawah foto baru.
                        </p>
                    </div>

                    <div class="lg:col-span-8 admin-card p-5 sm:p-6 space-y-5">
                        <div
                            :class="watermarkEnabled ? 'border-teal-border bg-teal-soft/65 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]' : 'border-navy-900/10 bg-white/55 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]'"
                            class="rounded-[16px] border p-4 transition-colors"
                        >
                            <input type="hidden" name="watermark_enabled" value="0">
                            <label for="watermark_enabled" class="flex items-start gap-3 cursor-pointer">
                                <input
                                    id="watermark_enabled"
                                    name="watermark_enabled"
                                    type="checkbox"
                                    value="1"
                                    x-model="watermarkEnabled"
                                    @checked($initialWatermarkEnabled)
                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-navy focus:ring-navy/30 cursor-pointer"
                                >
                                <span>
                                    <span class="block text-[14px] font-medium text-navy-950">Aktifkan watermark otomatis</span>
                                    <span class="block mt-0.5 text-[12.5px] text-slate-600">Hanya diterapkan pada foto baru ukuran lightbox (<code class="font-medium text-navy-800">large</code>).</span>
                                </span>
                            </label>
                        </div>

                        <div :class="watermarkEnabled ? 'opacity-100' : 'opacity-60'">
                            <x-form-input
                                name="watermark_text"
                                label="Teks Watermark"
                                :value="$settings['watermark_text'] ?? ''"
                                maxlength="120"
                                placeholder="Dokumentasi © Lapas Perempuan Semarang"
                            />
                        </div>
                    </div>
                </div>
            </section>

            {{-- Bilah Simpan Mengambang (Floating Liquid Glass Capsule) --}}
            <div class="sticky bottom-3 z-10 admin-glass-topbar admin-glass-topbar-bar px-5 py-3.5 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-[13px] text-slate-600">
                    Menyimpan seluruh tab sekaligus dan menyegarkan cache.
                </p>

                <div class="flex items-center justify-end shrink-0">
                    <x-button type="submit" variant="primary" class="bg-navy text-white border-navy hover:bg-navy-800">
                        Simpan Semua Pengaturan
                    </x-button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('modals')
    <x-confirm-modal name="reset-settings" method="POST" variant="primary" />
@endpush

@push('scripts')
    @vite('resources/js/admin-media-forms.js')
@endpush
