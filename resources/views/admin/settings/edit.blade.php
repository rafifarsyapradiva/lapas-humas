@extends('layouts.admin')

@section('page_title', 'Pengaturan Situs')
@section('page_subtitle', 'Kelola seluruh konten dinamis Hero, Pita Statistik, Tentang & Etika, Sosial Media, Footer, dan SEO.')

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
        class="btn-editorial inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-md border border-hairline bg-surface text-[14px] font-medium text-navy-900 hover:bg-warm-stone hover:border-border-strong transition-colors duration-150 cursor-pointer"
    >
        Reset Teks ke Default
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
                    'gallery_section_title', 'gallery_section_subtitle',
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
                    'instagram_section_title', 'instagram_section_description',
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

        $initialSeoMetaTitle = (string) old('seo_meta_title', $settings['seo_meta_title'] ?? '');
        $initialSeoMetaDescription = (string) old('seo_meta_description', $settings['seo_meta_description'] ?? '');
        $initialWatermarkEnabled = filter_var(
            old('watermark_enabled', ($settings['watermark_enabled'] ?? '0') === '1'),
            FILTER_VALIDATE_BOOLEAN
        );
    @endphp

    <div class="max-w-5xl space-y-6">
        {{-- Inline Flash Notifications --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true">
                {{ session('error') }}
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert type="error" title="Beberapa pengaturan belum valid">
                Mohon periksa kolom yang ditandai merah pada tab terkait. Perubahan Anda di seluruh tab tetap terjaga.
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
                'seoMetaTitle' => $initialSeoMetaTitle,
                'seoMetaDescription' => $initialSeoMetaDescription,
                'watermarkEnabled' => $initialWatermarkEnabled,
            ]))"
            class="space-y-6"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="active_tab" :value="activeTab">

            {{-- Accessible WAI-ARIA Tablist Navigation --}}
            <div class="rounded-lg border border-hairline bg-surface p-2 overflow-x-auto">
                <div
                    role="tablist"
                    aria-label="Kategori Pengaturan Situs"
                    aria-orientation="horizontal"
                    class="flex items-center gap-1.5 min-w-max"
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
                                ? 'bg-navy text-white border-navy'
                                : 'bg-transparent text-ink-700 border-transparent hover:bg-warm-stone hover:text-navy-900'"
                            class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-md border text-[14px] font-medium whitespace-nowrap transition-colors duration-150 cursor-pointer"
                        >
                            <span>{{ $tab['label'] }}</span>

                            @if ($errCount > 0)
                                <span
                                    :class="activeTab === '{{ $tab['id'] }}' ? 'bg-danger text-white' : 'bg-danger-soft text-danger border border-danger-border'"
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

            {{-- =====================================================================
                 TAB 1: IDENTITAS & HERO
                 ===================================================================== --}}
            <section
                id="settings-panel-hero"
                role="tabpanel"
                aria-labelledby="settings-tab-hero"
                tabindex="0"
                x-show="activeTab === 'hero'"
                class="space-y-8 focus:outline-none"
            >
                {{-- Grup 1A: Identitas & Teks Hero --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h2 class="font-editorial text-xl font-medium text-navy-900">
                            Identitas Website &amp; Hero
                        </h2>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Mengendalikan nama portal di navigasi, tajuk utama Hero layar pertama, deskripsi singkat, serta label dua tombol ajakan aksi (CTA).
                        </p>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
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
                            label="Tagline Website"
                            :value="$settings['site_tagline'] ?? ''"
                            maxlength="255"
                            placeholder="Etalase Visual Kegiatan Pembinaan & Karya Dokumentasi"
                            hint="Ditampilkan pada bilah identitas header desktop dan footer."
                        />

                        @include('admin.settings._image-field', [
                            'name' => 'site_logo',
                            'removeField' => 'remove_site_logo',
                            'label' => 'Logo Situs',
                            'hint' => 'Ditampilkan pada header, footer, panel admin, dan halaman login. Jika kosong atau dihapus, logo bawaan akan digunakan.',
                            'currentUrl' => $imageUrls['site_logo'] ?? asset('images/logo-lapas-perempuan.png'),
                            'allowRemove' => filled($imageUrls['site_logo'] ?? null),
                            'aspectClass' => 'aspect-[16/10]',
                            'fitClass' => 'object-contain p-2',
                            'previewContainerClass' => 'bg-white',
                            'maxUploadKb' => $maxUploadKb,
                        ])

                        <x-form-input
                            name="hero_title"
                            label="Judul Hero Utama"
                            :value="$settings['hero_title'] ?? ''"
                            maxlength="200"
                            placeholder="Dokumentasi Visual Kegiatan Lapas Perempuan Semarang"
                            :required="true"
                        />

                        <x-form-textarea
                            name="hero_subtitle"
                            label="Subjudul / Deskripsi Hero"
                            :value="$settings['hero_subtitle'] ?? ''"
                            :rows="3"
                            maxlength="1000"
                            hint="Disarankan 1–2 kalimat padat agar layar pertama tetap lega dan cepat terbaca."
                        />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <x-form-input
                                name="hero_cta_primary_label"
                                label="Label Tombol CTA Primer"
                                :value="$settings['hero_cta_primary_label'] ?? ''"
                                maxlength="60"
                                placeholder="Lihat Dokumentasi Foto"
                                hint="Mengarah ke halaman Foto Acara (/galeri)."
                                :required="true"
                            />

                            <x-form-input
                                name="hero_cta_secondary_label"
                                label="Label Tombol CTA Sekunder"
                                :value="$settings['hero_cta_secondary_label'] ?? ''"
                                maxlength="60"
                                placeholder="Tonton Galeri Video"
                                hint="Mengarah ke halaman Galeri Video (/video)."
                                :required="true"
                            />
                        </div>
                    </div>
                </div>

                {{-- Grup 1B: Visual & Kolase Editorial Hero --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Visual &amp; Kolase Hero
                        </h3>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Unggah foto utama Hero (lebar maks. 1600 px WebP) serta opsional 2 foto pendukung untuk kolase editorial. Mengganti foto otomatis menghapus berkas lama di penyimpanan.
                        </p>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-4">
                        @include('admin.settings._image-field', [
                            'name' => 'hero_image',
                            'removeField' => 'remove_hero_image',
                            'label' => 'Gambar Visual Hero Utama',
                            'hint' => 'Rekomendasi foto landscape tajam (16:9 atau 4:3) yang mewakili suasana kegiatan.',
                            'currentUrl' => $imageUrls['hero_image'] ?? null,
                            'aspectClass' => 'aspect-video-stage',
                            'maxUploadKb' => $maxUploadKb,
                        ])

                        @include('admin.settings._image-field', [
                            'name' => 'hero_collage_image_2',
                            'removeField' => 'remove_hero_collage_image_2',
                            'label' => 'Foto Kolase Editorial Hero 2 (Opsional)',
                            'hint' => 'Foto pendukung kedua untuk komposisi kolase editorial pada Hero.',
                            'currentUrl' => $imageUrls['hero_collage_image_2'] ?? null,
                            'aspectClass' => 'aspect-editorial-card',
                            'maxUploadKb' => $maxUploadKb,
                        ])

                        @include('admin.settings._image-field', [
                            'name' => 'hero_collage_image_3',
                            'removeField' => 'remove_hero_collage_image_3',
                            'label' => 'Foto Kolase Editorial Hero 3 (Opsional)',
                            'hint' => 'Foto pendukung ketiga untuk komposisi kolase editorial pada Hero.',
                            'currentUrl' => $imageUrls['hero_collage_image_3'] ?? null,
                            'aspectClass' => 'aspect-editorial-card',
                            'maxUploadKb' => $maxUploadKb,
                        ])
                    </div>
                </div>

                {{-- Grup 1C: Judul Section Galeri Foto & Video --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Tajuk Section Galeri &amp; Video
                        </h3>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Atur judul dan keterangan singkat Dokumentasi Foto Acara dan Galeri Video Karya. Tampil pada ringkasan Beranda sekaligus menjadi tajuk utama halaman dedikasi <code class="font-mono text-[12px]">/galeri</code> dan <code class="font-mono text-[12px]">/video</code>.
                        </p>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
                        <x-form-input
                            name="gallery_section_title"
                            label="Judul Section Dokumentasi Foto"
                            :value="$settings['gallery_section_title'] ?? ''"
                            maxlength="120"
                            :required="true"
                        />

                        <x-form-textarea
                            name="gallery_section_subtitle"
                            label="Subjudul Section Dokumentasi Foto"
                            :value="$settings['gallery_section_subtitle'] ?? ''"
                            :rows="2"
                            maxlength="400"
                        />

                        <div class="pt-4 border-t border-hairline space-y-5">
                            <x-form-input
                                name="video_section_title"
                                label="Judul Section Galeri Video"
                                :value="$settings['video_section_title'] ?? ''"
                                maxlength="120"
                                :required="true"
                            />

                            <x-form-textarea
                                name="video_section_subtitle"
                                label="Subjudul Section Galeri Video"
                                :value="$settings['video_section_subtitle'] ?? ''"
                                :rows="2"
                                maxlength="400"
                            />
                        </div>
                    </div>
                </div>
            </section>

            {{-- =====================================================================
                 TAB 2: PITA STATISTIK
                 ===================================================================== --}}
            <section
                id="settings-panel-stats"
                role="tabpanel"
                aria-labelledby="settings-tab-stats"
                tabindex="0"
                x-show="activeTab === 'stats'"
                x-cloak
                class="space-y-8 focus:outline-none"
            >
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h2 class="font-editorial text-xl font-medium text-navy-900">
                            Mode Pita Statistik
                        </h2>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Pilih apakah angka statistik pada Beranda dan halaman Tentang (<code class="font-mono text-[12px]">/tentang</code>) dihitung otomatis dari konten terpublikasi di database, atau memakai nilai override manual.
                        </p>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-6">
                        {{-- Pratinjau Hitungan Otomatis Live dari DB --}}
                        <div class="rounded-md border border-navy-100 bg-navy-50/75 p-4 space-y-3">
                            <p class="text-[13px] font-semibold text-navy-900">
                                Hitungan Otomatis Saat Ini (Hanya Konten Publik &amp; Lolos Izin Tayang)
                            </p>
                            <div class="grid grid-cols-3 gap-3">
                                <div class="rounded-md border border-hairline bg-surface p-3">
                                    <p class="text-[12px] text-ink-muted">Album Publik</p>
                                    <p class="mt-1 font-editorial text-2xl font-medium text-navy-900 tabular-nums">
                                        {{ number_format($autoStats['albums'], 0, ',', '.') }}
                                    </p>
                                </div>
                                <div class="rounded-md border border-hairline bg-surface p-3">
                                    <p class="text-[12px] text-ink-muted">Foto Terpublikasi</p>
                                    <p class="mt-1 font-editorial text-2xl font-medium text-navy-900 tabular-nums">
                                        {{ number_format($autoStats['photos'], 0, ',', '.') }}
                                    </p>
                                </div>
                                <div class="rounded-md border border-hairline bg-surface p-3">
                                    <p class="text-[12px] text-ink-muted">Video Publik</p>
                                    <p class="mt-1 font-editorial text-2xl font-medium text-navy-900 tabular-nums">
                                        {{ number_format($autoStats['videos'], 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Pilihan Mode Auto vs Manual --}}
                        <fieldset class="space-y-3">
                            <legend class="text-[14px] font-medium text-ink-900">
                                Sumber Angka Statistik <span class="text-danger" aria-hidden="true">*</span>
                            </legend>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label
                                    for="stats-mode-auto"
                                    :class="statsMode === 'auto' ? 'border-navy bg-navy-50/60' : 'border-hairline bg-surface hover:border-border-strong'"
                                    class="flex items-start gap-3 rounded-md border p-4 cursor-pointer transition-colors duration-150"
                                >
                                    <input
                                        id="stats-mode-auto"
                                        name="stats_mode"
                                        type="radio"
                                        value="auto"
                                        x-model="statsMode"
                                        @checked($initialStatsMode === 'auto')
                                        class="mt-1 h-4 w-4 text-navy border-border-strong focus:ring-navy/30 cursor-pointer"
                                    >
                                    <span>
                                        <span class="block text-[14px] font-semibold text-navy-900">Otomatis dari Database</span>
                                        <span class="block mt-0.5 text-[13px] text-ink-muted leading-snug">
                                            Angka selalu sinkron secara real-time dengan jumlah album, foto, dan video berstatus Publik.
                                        </span>
                                    </span>
                                </label>

                                <label
                                    for="stats-mode-manual"
                                    :class="statsMode === 'manual' ? 'border-navy bg-navy-50/60' : 'border-hairline bg-surface hover:border-border-strong'"
                                    class="flex items-start gap-3 rounded-md border p-4 cursor-pointer transition-colors duration-150"
                                >
                                    <input
                                        id="stats-mode-manual"
                                        name="stats_mode"
                                        type="radio"
                                        value="manual"
                                        x-model="statsMode"
                                        @checked($initialStatsMode === 'manual')
                                        class="mt-1 h-4 w-4 text-navy border-border-strong focus:ring-navy/30 cursor-pointer"
                                    >
                                    <span>
                                        <span class="block text-[14px] font-semibold text-navy-900">Override Manual</span>
                                        <span class="block mt-0.5 text-[13px] text-ink-muted leading-snug">
                                            Menampilkan angka kustom di bawah (cocok untuk merangkum arsip historis sebelum migrasi).
                                        </span>
                                    </span>
                                </label>
                            </div>

                            @error('stats_mode')
                                <p role="alert" class="text-[13px] font-medium text-danger">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        {{-- Label & Nilai Override 3 Metrik --}}
                        <div class="pt-4 border-t border-hairline space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                <x-form-input
                                    name="stats_albums_label"
                                    label="Label Statistik 1 (Album)"
                                    :value="$settings['stats_albums_label'] ?? ''"
                                    maxlength="60"
                                    placeholder="Dokumentasi"
                                    :required="true"
                                />

                                <div :class="statsMode === 'manual' ? 'opacity-100' : 'opacity-65'">
                                    <x-form-input
                                        name="stats_albums_manual"
                                        type="number"
                                        label="Nilai Override Jumlah Album"
                                        :value="$settings['stats_albums_manual'] ?? '0'"
                                        min="0"
                                        max="9999999"
                                        hint="Digunakan saat mode Override Manual aktif."
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                <x-form-input
                                    name="stats_photos_label"
                                    label="Label Statistik 2 (Foto)"
                                    :value="$settings['stats_photos_label'] ?? ''"
                                    maxlength="60"
                                    placeholder="Berita"
                                    :required="true"
                                />

                                <div :class="statsMode === 'manual' ? 'opacity-100' : 'opacity-65'">
                                    <x-form-input
                                        name="stats_photos_manual"
                                        type="number"
                                        label="Nilai Override Jumlah Foto"
                                        :value="$settings['stats_photos_manual'] ?? '0'"
                                        min="0"
                                        max="9999999"
                                        hint="Digunakan saat mode Override Manual aktif."
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                <x-form-input
                                    name="stats_videos_label"
                                    label="Label Statistik 3 (Video)"
                                    :value="$settings['stats_videos_label'] ?? ''"
                                    maxlength="60"
                                    placeholder="Video"
                                    :required="true"
                                />

                                <div :class="statsMode === 'manual' ? 'opacity-100' : 'opacity-65'">
                                    <x-form-input
                                        name="stats_videos_manual"
                                        type="number"
                                        label="Nilai Override Jumlah Video"
                                        :value="$settings['stats_videos_manual'] ?? '0'"
                                        min="0"
                                        max="9999999"
                                        hint="Digunakan saat mode Override Manual aktif."
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- =====================================================================
                 TAB 3: TENTANG & ETIKA PUBLIKASI
                 ===================================================================== --}}
            <section
                id="settings-panel-about"
                role="tabpanel"
                aria-labelledby="settings-tab-about"
                tabindex="0"
                x-show="activeTab === 'about'"
                x-cloak
                class="space-y-8 focus:outline-none"
            >
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h2 class="font-editorial text-xl font-medium text-navy-900">
                            Tentang Portal &amp; Etika Publikasi
                        </h2>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Jelaskan tujuan portal dokumentasi, kredit pengelola/kreator, serta pernyataan resmi status situs dan etika publikasi (PRD Bagian 9). Tampil ringkas di Beranda dan lengkap pada halaman dedikasi <code class="font-mono text-[12px]">/tentang</code>.
                        </p>
                        <div class="pt-1">
                            <a
                                href="{{ route('about.index') }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="editorial-link inline-flex items-center gap-1.5 text-[13px] font-medium text-navy-900 hover:text-navy-700"
                            >
                                <span>Lihat Halaman Tentang Publik</span>
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                </svg>
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
                        <x-form-input
                            name="about_title"
                            label="Judul Bagian Tentang"
                            :value="$settings['about_title'] ?? ''"
                            maxlength="160"
                            :required="true"
                        />

                        <x-form-textarea
                            name="about_description"
                            label="Deskripsi Tujuan Website"
                            :value="$settings['about_description'] ?? ''"
                            :rows="4"
                            maxlength="4000"
                            :required="true"
                        />

                        <x-form-input
                            name="about_credit"
                            label="Kredit Pembuat / Pengelola"
                            :value="$settings['about_credit'] ?? ''"
                            maxlength="255"
                            placeholder="Dikelola oleh Tim Dokumentasi & Humas Lapas Perempuan Semarang"
                        />

                        <x-form-textarea
                            name="about_publication_notice"
                            label="Pernyataan Resmi Status Situs &amp; Catatan Izin Publikasi (Disclaimer)"
                            :value="$settings['about_publication_notice'] ?? ''"
                            :rows="4"
                            maxlength="2000"
                            hint="Menjelaskan status situs (portofolio dokumentasi / kerja sama humas) serta jaminan privasi WBP dan keamanan fasilitas."
                            :required="true"
                        />

                        <div class="pt-3 border-t border-hairline">
                            @include('admin.settings._image-field', [
                                'name' => 'about_image',
                                'removeField' => 'remove_about_image',
                                'label' => 'Foto / Ilustrasi Bagian Tentang (Opsional)',
                                'hint' => 'Ditampilkan berdampingan dengan narasi Tentang di Beranda dan halaman /tentang.',
                                'currentUrl' => $imageUrls['about_image'] ?? null,
                                'aspectClass' => 'aspect-editorial-card',
                                'maxUploadKb' => $maxUploadKb,
                            ])
                        </div>
                    </div>
                </div>
            </section>

            {{-- =====================================================================
                 TAB 4: SOSIAL MEDIA & KONTAK FOOTER
                 ===================================================================== --}}
            <section
                id="settings-panel-social_contact"
                role="tabpanel"
                aria-labelledby="settings-tab-social_contact"
                tabindex="0"
                x-show="activeTab === 'social_contact'"
                x-cloak
                class="space-y-8 focus:outline-none"
            >
                {{-- Kanal Instagram --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h2 class="font-editorial text-xl font-medium text-navy-900">
                            Kanal Instagram Resmi
                        </h2>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Digunakan pada tombol <strong>Ikuti Instagram</strong> di header, ringkasan Beranda, halaman dedikasi <code class="font-mono text-[12px]">/instagram</code>, blok kanal resmi <code class="font-mono text-[12px]">/tentang</code>, serta atribusi resmi di footer.
                        </p>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <x-form-input
                                name="instagram_handle"
                                label="Handle Instagram"
                                :value="$settings['instagram_handle'] ?? ''"
                                maxlength="80"
                                placeholder="@lapasperempuansemarang"
                                :required="true"
                            />

                            <x-form-input
                                name="instagram_url"
                                type="url"
                                label="URL Profil Instagram"
                                :value="$settings['instagram_url'] ?? ''"
                                maxlength="500"
                                placeholder="https://www.instagram.com/lapasperempuansemarang/"
                                hint="Hanya menerima domain instagram.com / www.instagram.com."
                                :required="true"
                            />
                        </div>

                        <x-form-input
                            name="instagram_section_title"
                            label="Judul Section Highlight Instagram"
                            :value="$settings['instagram_section_title'] ?? ''"
                            maxlength="120"
                            :required="true"
                        />

                        <x-form-textarea
                            name="instagram_section_description"
                            label="Teks Ajakan / Deskripsi Section Instagram"
                            :value="$settings['instagram_section_description'] ?? ''"
                            :rows="3"
                            maxlength="600"
                        />
                    </div>
                </div>

                {{-- Kontak Admin & Footer --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Kontak Admin &amp; Footer
                        </h3>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Menyediakan jalur pertanyaan dokumentasi bagi publik/media pada Footer serta blok Kanal Resmi &amp; Kontak di halaman <code class="font-mono text-[12px]">/tentang</code>, lengkap dengan hak cipta dan disclaimer.
                        </p>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <x-form-input
                                name="contact_email"
                                type="email"
                                label="Email Kontak Admin (Opsional)"
                                :value="$settings['contact_email'] ?? ''"
                                maxlength="160"
                                placeholder="humas@lapasperempuansemarang.id"
                            />

                            <x-form-input
                                name="contact_whatsapp"
                                type="text"
                                label="WhatsApp Kontak Admin (Opsional)"
                                :value="$settings['contact_whatsapp'] ?? ''"
                                maxlength="40"
                                placeholder="+62 812-3456-7890"
                                hint="Kosongkan jika tidak ingin menampilkan tautan WhatsApp di footer."
                            />
                        </div>

                        <x-form-textarea
                            name="contact_address"
                            label="Alamat / Lokasi Instansi (Opsional)"
                            :value="$settings['contact_address'] ?? ''"
                            :rows="2"
                            maxlength="400"
                        />

                        <x-form-input
                            name="footer_copyright"
                            label="Teks Hak Cipta Footer"
                            :value="$settings['footer_copyright'] ?? ''"
                            maxlength="200"
                            :required="true"
                        />

                        <x-form-textarea
                            name="footer_disclaimer"
                            label="Catatan Disclaimer Singkat Footer"
                            :value="$settings['footer_disclaimer'] ?? ''"
                            :rows="3"
                            maxlength="1000"
                        />
                    </div>
                </div>
            </section>

            {{-- =====================================================================
                 TAB 5: SEO & MEDIA
                 ===================================================================== --}}
            <section
                id="settings-panel-seo_media"
                role="tabpanel"
                aria-labelledby="settings-tab-seo_media"
                tabindex="0"
                x-show="activeTab === 'seo_media'"
                x-cloak
                class="space-y-8 focus:outline-none"
            >
                {{-- SEO & Open Graph --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h2 class="font-editorial text-xl font-medium text-navy-900">
                            SEO &amp; Open Graph Default
                        </h2>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Mengatur pratinjau tautan (<code class="font-mono text-[12px]">og:title</code>, <code class="font-mono text-[12px]">og:description</code>, <code class="font-mono text-[12px]">og:image</code>) ketika halaman beranda dibagikan ke WhatsApp, media sosial, atau mesin pencari.
                        </p>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
                        <div class="space-y-1.5">
                            <x-form-input
                                name="seo_meta_title"
                                label="Default SEO Meta Title"
                                :value="$initialSeoMetaTitle"
                                x-model="seoMetaTitle"
                                maxlength="160"
                                :required="true"
                            />
                            <p class="text-[12px] text-ink-muted tabular-nums">
                                Panjang saat ini: <strong x-text="seoMetaTitle.length"></strong> / 160 karakter (ideal 50–65 karakter).
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <x-form-textarea
                                name="seo_meta_description"
                                label="Default SEO Meta Description"
                                :value="$initialSeoMetaDescription"
                                x-model="seoMetaDescription"
                                :rows="3"
                                maxlength="320"
                            />
                            <p class="text-[12px] text-ink-muted tabular-nums">
                                Panjang saat ini: <strong x-text="seoMetaDescription.length"></strong> / 320 karakter (ideal 120–160 karakter).
                            </p>
                        </div>

                        <div class="pt-3 border-t border-hairline">
                            @include('admin.settings._image-field', [
                                'name' => 'seo_og_image',
                                'removeField' => 'remove_seo_og_image',
                                'label' => 'Default Open Graph Image (og:image)',
                                'hint' => 'Rekomendasi rasio 1.91:1 (1200 × 630 px) untuk kartu pratinjau WhatsApp & media sosial.',
                                'currentUrl' => $imageUrls['seo_og_image'] ?? null,
                                'aspectClass' => 'aspect-video-stage',
                                'maxUploadKb' => $maxUploadKb,
                            ])
                        </div>
                    </div>
                </div>

                {{-- Persiapan Media & Watermark Fase 2 --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
                    <div class="lg:col-span-4 space-y-1.5">
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Media &amp; Watermark (Fase 2)
                        </h3>
                        <p class="text-[14px] text-ink-muted leading-relaxed">
                            Pengaturan persiapan proteksi aset karya foto opsional (PRD Bagian 9 &amp; 10) untuk menambahkan watermark teks tipis semi-transparan di sudut bawah foto saat proses resize.
                        </p>
                    </div>

                    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
                        <div
                            :class="watermarkEnabled ? 'border-teal-border bg-teal-soft/55' : 'border-hairline bg-warm-paper/75'"
                            class="rounded-md border p-4 transition-colors duration-150"
                        >
                            <input type="hidden" name="watermark_enabled" value="0">
                            <label for="watermark_enabled" class="flex items-start gap-3.5 cursor-pointer">
                                <input
                                    id="watermark_enabled"
                                    name="watermark_enabled"
                                    type="checkbox"
                                    value="1"
                                    x-model="watermarkEnabled"
                                    @checked($initialWatermarkEnabled)
                                    class="mt-1 h-5 w-5 shrink-0 rounded border-border-strong text-navy focus:ring-navy/30 cursor-pointer"
                                >
                                <span class="space-y-1">
                                    <span class="block text-[14px] font-semibold text-navy-900 leading-snug">
                                        Aktifkan Watermark Teks Otomatis pada Unggahan Foto Baru
                                    </span>
                                    <span class="block text-[13px] text-ink-700 leading-relaxed">
                                        Setiap foto album yang diunggah setelah opsi ini aktif akan diberi watermark teks tipis semi-transparan di sudut kanan bawah pada versi tampilan lightbox (<code class="font-mono text-[12px]">large</code>), sementara thumbnail grid tetap bersih.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div :class="watermarkEnabled ? 'opacity-100' : 'opacity-70'">
                            <x-form-input
                                name="watermark_text"
                                label="Teks Watermark Foto"
                                :value="$settings['watermark_text'] ?? ''"
                                maxlength="120"
                                placeholder="Dokumentasi © Lapas Perempuan Semarang"
                                hint="Wajib diisi apabila opsi watermark di atas diaktifkan."
                            />
                        </div>
                    </div>
                </div>
            </section>

            {{-- Bar Simpan Terpadu (menyimpan seluruh 5 tab sekaligus) --}}
            <div class="sticky bottom-3 z-10 rounded-lg border border-hairline bg-surface/95 backdrop-blur-sm p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                <p class="text-[13px] text-ink-muted leading-snug">
                    Menyimpan perubahan di <strong>seluruh 5 tab</strong> sekaligus dan otomatis menyegarkan cache halaman publik.
                </p>

                <div class="flex items-center justify-end gap-2.5 shrink-0">
                    <x-button type="submit" variant="primary">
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
