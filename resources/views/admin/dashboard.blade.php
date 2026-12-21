@extends('layouts.admin')

@section('page_title', 'Dashboard')

@section('content')
    @php
        use Illuminate\Support\Facades\Route;

        $albumsIndexHref = Route::has('admin.albums.index')
            ? route('admin.albums.index')
            : url('/admin/albums');

        $resolveAlbumEditHref = static function (int $albumId): string {
            return Route::has('admin.albums.edit')
                ? route('admin.albums.edit', ['album' => $albumId])
                : url("/admin/albums/{$albumId}/edit");
        };

        $categoryChart = $charts['categoryDistribution'];
        $trendChart = $charts['monthlyTrend'];
        $engagementChart = $charts['engagement'];
        $engagement = $metrics['engagement'];
        $instagramHandle = trim((string) site_setting('instagram_handle', '@lapasperempuansemarang')) ?: '@lapasperempuansemarang';

        $todayLabel = now()->locale('id')->translatedFormat('l, d F Y');
        $maxAlbumViews = max(1, (int) ($topViewedAlbums->max('views_count') ?? 0));
    @endphp

    <div class="space-y-6">
        {{-- Intro & Quick Action Bar --}}
        <section class="admin-card ios-bevel-ring p-5 sm:px-6 sm:py-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-[21px] sm:text-[23px] font-semibold text-navy-950 tracking-tight leading-snug">
                        Ringkasan Portal Dokumentasi
                    </h2>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/75 border border-white/90 px-3 py-0.5 text-[12px] font-medium text-slate-700 shadow-[inset_0_1px_0_rgba(255,255,255,1),0_2px_6px_rgba(15,36,62,0.06)]">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 shadow-[0_0_6px_rgba(16,185,129,0.7)]" aria-hidden="true"></span>
                        {{ $todayLabel }}
                    </span>
                </div>
                <p class="mt-1 text-[13.5px] text-slate-600">
                    Pantau statistik arsip foto, tren publikasi bulanan, interaksi pengunjung, dan antrean izin tayang.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @foreach ($quickActions as $action)
                    <x-button
                        :variant="$action['variant']"
                        size="sm"
                        :href="$action['href']"
                        class="rounded-full {{ $action['variant'] === 'primary' ? 'ios-liquid-cta text-white border-white/25' : 'admin-glass-pill-btn text-navy-900 border-white/85' }}"
                    >
                        {{ $action['label'] }}
                    </x-button>
                @endforeach
            </div>
        </section>

        {{-- Peringatan Etika Publikasi (hanya muncul bila ada konten berstatus Publik namun belum dicentang izin) --}}
        @if ($attention['total_pending_clearance'] > 0)
            <x-alert type="warning" title="Konten Menunggu Checklist Izin Publikasi" class="rounded-xl shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                Terdapat <strong>{{ $attention['total_pending_clearance'] }}</strong> konten berstatus Publik yang belum dicentang verifikasi izin publikasinya, sehingga otomatis masih disembunyikan dari halaman publik. Tinjau pada panel <strong>Perlu Ditinjau</strong> di bawah.
            </x-alert>
        @endif

        {{-- 4 Kartu KPI Utama --}}
        <section aria-labelledby="heading-dashboard-metrics">
            <h2 id="heading-dashboard-metrics" class="sr-only">Ringkasan Statistik Konten</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 lg:gap-5">
                {{-- KPI 1: Total Album --}}
                <article class="admin-card admin-card-interactive ios-bevel-ring p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-slate-600">Total Album Acara</p>
                            <p class="mt-2 text-[32px] font-bold text-navy-950 leading-none tracking-tight tabular-nums">
                                {{ number_format($metrics['albums']['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="liquid-glass-squircle inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-navy-900" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <circle cx="8.5" cy="10" r="1.5"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                            </svg>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-navy-900/[0.07]">
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/12 px-2.5 py-0.5 text-[12px] font-medium text-emerald-800 border border-emerald-500/20 tabular-nums">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            {{ $metrics['albums']['published'] }} Publik
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-0.5 text-[12px] font-medium text-amber-900 border border-amber-500/20 tabular-nums">
                            {{ $metrics['albums']['draft'] }} Draft
                        </span>
                        @if ($metrics['albums']['pending_clearance'] > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-500/12 px-2.5 py-0.5 text-[12px] font-medium text-red-800 border border-red-500/20 tabular-nums">
                                {{ $metrics['albums']['pending_clearance'] }} Belum Izin
                            </span>
                        @endif
                    </div>
                </article>

                {{-- KPI 2: Foto Terpublikasi --}}
                <article class="admin-card admin-card-interactive ios-bevel-ring p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-slate-600">Foto Terpublikasi</p>
                            <p class="mt-2 text-[32px] font-bold text-navy-950 leading-none tracking-tight tabular-nums">
                                {{ number_format($metrics['photos']['published'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="liquid-glass-squircle inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-gold-dark" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h3l1.5-2h7L17 7h3a1.5 1.5 0 011.5 1.5v9A1.5 1.5 0 0120 19H4a1.5 1.5 0 01-1.5-1.5v-9A1.5 1.5 0 014 7z"/>
                                <circle cx="12" cy="13" r="3.25"/>
                            </svg>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-navy-900/[0.07] text-[12px]">
                        <span class="text-slate-600">
                            Total arsip: <strong class="font-semibold text-navy-950 tabular-nums">{{ number_format($metrics['photos']['total'], 0, ',', '.') }}</strong>
                        </span>
                        @if ($metrics['photos']['unpublished'] > 0)
                            <span class="inline-flex items-center rounded-full bg-amber-500/12 px-2.5 py-0.5 font-medium text-amber-900 border border-amber-500/20 tabular-nums">
                                {{ $metrics['photos']['unpublished'] }} Draft
                            </span>
                        @endif
                    </div>
                </article>

                {{-- KPI 3: Highlight Instagram --}}
                <article class="admin-card admin-card-interactive ios-bevel-ring p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-slate-600">Highlight Instagram</p>
                            <p class="mt-2 text-[32px] font-bold text-navy-950 leading-none tracking-tight tabular-nums">
                                {{ number_format($metrics['instagram']['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="liquid-glass-squircle inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-teal-dark" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                <circle cx="12" cy="12" r="4"/>
                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                            </svg>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-navy-900/[0.07]">
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/12 px-2.5 py-0.5 text-[12px] font-medium text-emerald-800 border border-emerald-500/20 tabular-nums">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            {{ $metrics['instagram']['published'] }} Publik
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-0.5 text-[12px] font-medium text-amber-900 border border-amber-500/20 tabular-nums">
                            {{ $metrics['instagram']['draft'] }} Draft
                        </span>
                        @if ($metrics['instagram']['pending_clearance'] > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-500/12 px-2.5 py-0.5 text-[12px] font-medium text-red-800 border border-red-500/20 tabular-nums">
                                {{ $metrics['instagram']['pending_clearance'] }} Belum Izin
                            </span>
                        @endif
                    </div>
                </article>

                {{-- KPI 4: Video Karya --}}
                <article class="admin-card admin-card-interactive ios-bevel-ring p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-slate-600">Video Karya</p>
                            <p class="mt-2 text-[32px] font-bold text-navy-950 leading-none tracking-tight tabular-nums">
                                {{ number_format($metrics['videos']['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="liquid-glass-squircle inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-navy-800" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                            </svg>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-navy-900/[0.07]">
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/12 px-2.5 py-0.5 text-[12px] font-medium text-emerald-800 border border-emerald-500/20 tabular-nums">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            {{ $metrics['videos']['published'] }} Publik
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2.5 py-0.5 text-[12px] font-medium text-amber-900 border border-amber-500/20 tabular-nums">
                            {{ $metrics['videos']['draft'] }} Draft
                        </span>
                        @if ($metrics['videos']['featured'] > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-gold/15 px-2.5 py-0.5 text-[12px] font-medium text-gold-dark border border-gold/30 tabular-nums">
                                {{ $metrics['videos']['featured'] }} Unggulan
                            </span>
                        @endif
                    </div>
                </article>
            </div>
        </section>

        {{-- Baris Grafik Utama (Asimetris 8 / 4 untuk hierarki visual profesional) --}}
        <section aria-labelledby="heading-dashboard-charts" class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <h2 id="heading-dashboard-charts" class="sr-only">Visualisasi Statistik Dokumentasi</h2>

            {{-- Grafik Utama: Tren Publikasi Bulanan (8 kolom) --}}
            <article class="xl:col-span-8 admin-card ios-bevel-ring p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-5">
                    <div>
                        <h3 class="text-[16px] font-semibold text-slate-900 tracking-tight">
                            Tren Publikasi Bulanan
                        </h3>
                        <p class="mt-0.5 text-[13px] text-slate-500">
                            Konten berstatus Publik &amp; lolos izin tayang per bulan.
                        </p>
                    </div>

                    @if ($trendChart['hasData'])
                        <div class="admin-segmented self-start shrink-0" role="group" aria-label="Rentang waktu tren publikasi">
                            <button
                                type="button"
                                data-trend-range="6"
                                aria-pressed="false"
                                class="min-h-[34px] px-3.5 rounded-full text-[12.5px] font-medium text-slate-600 hover:text-navy-950 transition-all duration-200 cursor-pointer"
                            >
                                6 Bulan
                            </button>
                            <button
                                type="button"
                                data-trend-range="12"
                                aria-pressed="true"
                                class="min-h-[34px] px-3.5 rounded-full text-[12.5px] font-semibold bg-white/95 text-navy-950 shadow-xs transition-all duration-200 cursor-pointer"
                            >
                                12 Bulan
                            </button>
                        </div>
                    @endif
                </div>

                @if ($trendChart['hasData'])
                    <div class="relative h-[290px] sm:h-[310px] w-full">
                        <canvas
                            id="chart-monthly-trend"
                            role="img"
                            aria-label="Grafik tren publikasi bulanan album, highlight Instagram, dan video karya"
                        ></canvas>
                    </div>

                    <table class="sr-only">
                        <caption>Ringkasan tren publikasi bulanan 12 bulan terakhir</caption>
                        <thead>
                            <tr>
                                <th scope="col">Bulan</th>
                                <th scope="col">Album</th>
                                <th scope="col">Instagram</th>
                                <th scope="col">Video</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($trendChart['fullLabels'] as $index => $monthLabel)
                                <tr>
                                    <td>{{ $monthLabel }}</td>
                                    <td>{{ $trendChart['albums'][$index] ?? 0 }}</td>
                                    <td>{{ $trendChart['instagram'][$index] ?? 0 }}</td>
                                    <td>{{ $trendChart['videos'][$index] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <x-empty-state
                        icon="chart"
                        :compact="true"
                        title="Belum ada data tren publikasi"
                        description="Tren bulanan akan terbentuk secara otomatis setelah ada album, highlight Instagram, atau video yang diterbitkan."
                        class="my-auto"
                    />
                @endif
            </article>

            {{-- Grafik Samping: Distribusi per Kategori (4 kolom) --}}
            <article class="xl:col-span-4 admin-card ios-bevel-ring p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-5">
                    <div>
                        <h3 class="text-[16px] font-semibold text-slate-900 tracking-tight">
                            Distribusi per Kategori
                        </h3>
                        <p class="mt-0.5 text-[13px] text-slate-500">
                            Sebaran album dan total foto.
                        </p>
                    </div>

                    @if ($categoryChart['hasData'])
                        <div class="admin-segmented self-start shrink-0" role="group" aria-label="Mode tampilan grafik distribusi kategori">
                            <button
                                type="button"
                                data-category-chart-mode="bar"
                                aria-pressed="true"
                                class="min-h-[34px] px-3 rounded-full text-[12.5px] font-semibold bg-white/95 text-navy-950 shadow-xs transition-all duration-200 cursor-pointer"
                            >
                                Batang
                            </button>
                            <button
                                type="button"
                                data-category-chart-mode="doughnut"
                                aria-pressed="false"
                                class="min-h-[34px] px-3 rounded-full text-[12.5px] font-medium text-slate-600 hover:text-navy-950 transition-all duration-200 cursor-pointer"
                            >
                                Proporsi
                            </button>
                        </div>
                    @endif
                </div>

                @if ($categoryChart['hasData'])
                    <div class="relative h-[290px] sm:h-[310px] w-full">
                        <canvas
                            id="chart-category-distribution"
                            role="img"
                            aria-label="Grafik distribusi jumlah album dan foto per kategori kegiatan"
                        ></canvas>
                    </div>

                    <table class="sr-only">
                        <caption>Ringkasan distribusi album dan foto per kategori</caption>
                        <thead>
                            <tr>
                                <th scope="col">Kategori</th>
                                <th scope="col">Total Album</th>
                                <th scope="col">Total Foto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categoryChart['labels'] as $index => $label)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td>{{ $categoryChart['albums'][$index] ?? 0 }}</td>
                                    <td>{{ $categoryChart['photos'][$index] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <x-empty-state
                        icon="chart"
                        :compact="true"
                        title="Belum ada distribusi kategori"
                        description="Grafik sebaran album dan foto per kategori akan tampil otomatis setelah album pertama ditambahkan."
                        class="my-auto"
                    />
                @endif
            </article>
        </section>

        {{-- Analitik Interaksi Publik & Album Terpopuler --}}
        <section aria-labelledby="heading-dashboard-engagement" class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <h2 id="heading-dashboard-engagement" class="sr-only">Analitik Kunjungan Album dan Klik Menuju Instagram</h2>

            {{-- Kiri: Perbandingan Interaksi Publik + Ringkasan 2 Metrik Terintegrasi --}}
            <article class="xl:col-span-7 admin-card ios-bevel-ring p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-[16px] font-semibold text-slate-900 tracking-tight">
                            Perbandingan Interaksi Publik
                        </h3>
                        <p class="mt-0.5 text-[13px] text-slate-500">
                            Kunjungan album terpopuler dibanding klik menuju kanal Instagram.
                        </p>
                    </div>

                    @if ($engagementChart['hasData'] && $engagementChart['hasInstagramClicks'])
                        <div class="admin-segmented self-start shrink-0" role="group" aria-label="Mode tampilan grafik interaksi publik">
                            <button
                                type="button"
                                data-engagement-mode="comparison"
                                aria-pressed="true"
                                class="min-h-[34px] px-3.5 rounded-full text-[12.5px] font-semibold bg-white/95 text-navy-950 shadow-xs transition-all duration-200 cursor-pointer"
                            >
                                Perbandingan
                            </button>
                            <button
                                type="button"
                                data-engagement-mode="instagram"
                                aria-pressed="false"
                                class="min-h-[34px] px-3.5 rounded-full text-[12.5px] font-medium text-slate-600 hover:text-navy-950 transition-all duration-200 cursor-pointer"
                            >
                                Klik Instagram
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Ringkasan 2 Metrik Interaksi terpadu (rapi & hemat ruang vertikal) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                    <div class="admin-glass-inset px-4 py-3.5 flex items-center gap-3.5">
                        <span class="liquid-glass-squircle inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-teal-dark" aria-hidden="true">
                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5M10 14L19 5"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 13v5a1 1 0 01-1 1H6a1 1 0 01-1-1V6a1 1 0 011-1h5"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[12px] font-medium text-slate-600">Total Klik Menuju Instagram</p>
                            <p class="text-[22px] font-bold text-navy-950 leading-tight tracking-tight tabular-nums">
                                {{ number_format($engagement['instagram_total_clicks'], 0, ',', '.') }}
                            </p>
                            <p class="text-[11.5px] text-slate-500 truncate mt-0.5">
                                Highlight {{ number_format($engagement['instagram_highlight_clicks'], 0, ',', '.') }} &middot; Profil {{ $instagramHandle }} {{ number_format($engagement['instagram_profile_clicks'], 0, ',', '.') }}
                            </p>
                        </div>
                    </div>

                    <div class="admin-glass-inset px-4 py-3.5 flex items-center gap-3.5">
                        <span class="liquid-glass-squircle inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-navy-900" aria-hidden="true">
                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[12px] font-medium text-slate-600">Total Kunjungan Album</p>
                            <p class="text-[22px] font-bold text-navy-950 leading-tight tracking-tight tabular-nums">
                                {{ number_format($engagement['total_album_views'], 0, ',', '.') }}
                            </p>
                            <p class="text-[11.5px] text-slate-500 truncate mt-0.5">
                                {{ $topViewedAlbums->count() }} album teratas tercatat aktif
                            </p>
                        </div>
                    </div>
                </div>

                @if ($engagementChart['hasData'])
                    <div class="relative h-[250px] sm:h-[270px] w-full mt-auto">
                        <canvas
                            id="chart-engagement"
                            role="img"
                            aria-label="Grafik perbandingan kunjungan album terpopuler dan klik menuju Instagram"
                        ></canvas>
                    </div>

                    <table class="sr-only">
                        <caption>Ringkasan perbandingan interaksi album terpopuler dan klik Instagram</caption>
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col">Jumlah Interaksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($engagementChart['comparison']['fullLabels'] as $idx => $itemLabel)
                                <tr>
                                    <td>{{ $itemLabel }}</td>
                                    <td>{{ $engagementChart['comparison']['values'][$idx] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <x-empty-state
                        icon="chart"
                        :compact="true"
                        title="Belum ada data interaksi publik"
                        description="Grafik perbandingan kunjungan album dan klik menuju Instagram akan tampil otomatis setelah pengunjung membuka album atau mengklik tautan Instagram."
                        class="my-auto"
                    />
                @endif
            </article>

            {{-- Kanan: Widget Album Paling Banyak Dilihat --}}
            <article class="xl:col-span-5 admin-card ios-bevel-ring overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-[16px] font-semibold text-slate-900 tracking-tight">
                            Album Paling Banyak Dilihat
                        </h3>
                        <p class="mt-0.5 text-[13px] text-slate-500">
                            5 album dokumentasi publik dengan kunjungan tertinggi.
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-navy-50 px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 ring-1 ring-inset ring-navy-100 tabular-nums shrink-0">
                        Top {{ $topViewedAlbums->count() }}
                    </span>
                </div>

                @if ($topViewedAlbums->isNotEmpty())
                    <ol class="divide-y divide-slate-100 flex-1">
                        @foreach ($topViewedAlbums as $rankIndex => $popularAlbum)
                            @php
                                $viewPercent = $maxAlbumViews > 0
                                    ? min(100, (int) round(((int) $popularAlbum->views_count / $maxAlbumViews) * 100))
                                    : 0;
                            @endphp
                            <li class="px-5 py-3.5 sm:px-6 hover:bg-slate-50/80 transition-colors duration-150">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3 min-w-0 flex-1">
                                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[12px] font-bold tabular-nums mt-0.5 {{ $rankIndex === 0 ? 'bg-amber-100 text-amber-800 ring-1 ring-inset ring-amber-300/70' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $rankIndex + 1 }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[13.5px] font-semibold text-slate-900 leading-snug truncate" title="{{ $popularAlbum->title }}">
                                                {{ $popularAlbum->title }}
                                            </p>
                                            <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[12px] text-slate-500">
                                                <span>{{ $popularAlbum->category_name ?? 'Dokumentasi' }}</span>
                                                <span aria-hidden="true">&middot;</span>
                                                <span class="tabular-nums">{{ $popularAlbum->photos_count }} foto</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <p class="text-[15px] font-bold text-slate-900 leading-none tabular-nums">
                                            {{ number_format((int) $popularAlbum->views_count, 0, ',', '.') }}
                                        </p>
                                        <p class="mt-1 text-[11px] text-slate-400">views</p>
                                    </div>
                                </div>

                                <div class="mt-2.5 pl-10 flex items-center gap-3">
                                    <div class="h-1.5 flex-1 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                        <div
                                            class="h-full rounded-full {{ $rankIndex === 0 ? 'bg-gold' : 'bg-navy-700/75' }}"
                                            style="width: {{ $viewPercent }}%"
                                        ></div>
                                    </div>
                                    <div class="flex items-center gap-2.5 shrink-0 text-[11.5px] font-medium">
                                        <a
                                            href="{{ route('gallery.show', ['slug' => $popularAlbum->slug]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-teal-700 hover:text-navy-900 transition-colors"
                                        >
                                            Publik
                                        </a>
                                        <a
                                            href="{{ $resolveAlbumEditHref($popularAlbum->id) }}"
                                            class="text-slate-500 hover:text-navy-900 transition-colors"
                                        >
                                            Edit
                                        </a>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="p-5 sm:p-6 my-auto">
                        <x-empty-state
                            icon="photo"
                            :compact="true"
                            title="Belum ada data kunjungan album"
                            description="Daftar album terpopuler akan muncul otomatis begitu pengunjung membuka halaman detail album publik."
                        />
                    </div>
                @endif
            </article>
        </section>

        {{-- Panel Aktivitas: 5 Album Terbaru & Pengingat Draft/Izin Publikasi --}}
        <section aria-labelledby="heading-dashboard-activity" class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <h2 id="heading-dashboard-activity" class="sr-only">Aktivitas Terbaru dan Pengingat Kelayakan Tayang</h2>

            {{-- Kiri: 5 Album Terbaru --}}
            <article class="xl:col-span-7 admin-card ios-bevel-ring overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-[16px] font-semibold text-slate-900 tracking-tight">
                            5 Album Terbaru
                        </h3>
                        <p class="mt-0.5 text-[13px] text-slate-500">
                            Diurutkan berdasarkan tanggal pelaksanaan kegiatan terakhir.
                        </p>
                    </div>
                    <a
                        href="{{ $albumsIndexHref }}"
                        class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[12.5px] font-semibold text-navy-900 hover:bg-slate-100 transition-colors shrink-0"
                    >
                        Kelola Semua
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                @if ($recentAlbums->isNotEmpty())
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentAlbums as $album)
                            <li class="px-5 py-3.5 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/80 transition-colors duration-150">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <span class="hidden sm:inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 mt-0.5" aria-hidden="true">
                                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                            <circle cx="8.5" cy="10" r="1.5"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <p class="text-[14px] font-semibold text-slate-900 leading-snug">
                                            {{ $album->title }}
                                        </p>
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[12.5px] text-slate-500">
                                            <span class="font-medium text-slate-600">{{ $album->category?->name ?? 'Tanpa Kategori' }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                            <span>{{ $album->formatted_event_date ?? '-' }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                            <span class="tabular-nums">{{ $album->photos_count }} foto</span>
                                        </div>
                                        <div class="pt-0.5">
                                            <x-status-badge
                                                :status="$album->status"
                                                :cleared="$album->is_cleared_for_public"
                                                size="sm"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div class="shrink-0 self-start sm:self-center">
                                    <a
                                        href="{{ $resolveAlbumEditHref($album->id) }}"
                                        class="admin-glass-pill-btn inline-flex items-center justify-center min-h-[34px] px-4 text-[13px] font-medium text-navy-900"
                                    >
                                        Edit
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="p-5 sm:p-6 my-auto">
                        <x-empty-state
                            icon="photo"
                            :compact="true"
                            title="Belum ada album dokumentasi"
                            description="Buat album pertama untuk mulai mengelola arsip foto kegiatan secara terstruktur."
                        >
                            <x-button variant="primary" size="sm" :href="$quickActions[0]['href']">
                                {{ $quickActions[0]['label'] }}
                            </x-button>
                        </x-empty-state>
                    </div>
                @endif
            </article>

            {{-- Kanan: Pengingat Draft & Izin Publikasi --}}
            <article class="xl:col-span-5 admin-card ios-bevel-ring overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-[16px] font-semibold text-slate-900 tracking-tight">
                            Perlu Ditinjau
                        </h3>
                        <p class="mt-0.5 text-[13px] text-slate-500">
                            Antrean Draft dan verifikasi izin publikasi.
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[12px] font-semibold tabular-nums shrink-0 {{ $attention['total_pending'] > 0 ? 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200/80' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200/80' }}">
                        {{ $attention['total_pending'] }} item
                    </span>
                </div>

                @if ($attention['items']->isNotEmpty())
                    <div class="px-5 py-2.5 sm:px-6 bg-white/40 border-b border-navy-900/[0.07] flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] font-medium">
                        <span class="inline-flex items-center gap-1.5 text-amber-800 tabular-nums">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                            {{ $attention['total_draft'] }} berstatus Draft
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-red-700 tabular-nums">
                            <span class="h-1.5 w-1.5 rounded-full bg-red-500" aria-hidden="true"></span>
                            {{ $attention['total_pending_clearance'] }} belum izin tayang
                        </span>
                    </div>

                    <ul class="divide-y divide-slate-100 flex-1">
                        @foreach ($attention['items'] as $item)
                            <li class="px-5 py-3.5 sm:px-6 flex items-start justify-between gap-3 hover:bg-slate-50/80 transition-colors duration-150 {{ $item['needs_urgent_clearance'] ? 'border-l-[3px] border-l-red-500 bg-red-50/20' : '' }}">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11.5px] font-semibold text-slate-700">
                                            {{ $item['type_label'] }}
                                        </span>
                                        @if ($item['needs_urgent_clearance'])
                                            <span class="text-[11.5px] font-semibold text-red-700">
                                                Tersembunyi hingga izin dicentang
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[13.5px] font-semibold text-slate-900 leading-snug break-words">
                                        {{ $item['title'] }}
                                    </p>
                                    @if ($item['subtitle'] !== '')
                                        <p class="text-[12px] text-slate-500">
                                            {{ $item['subtitle'] }}
                                        </p>
                                    @endif
                                    <div class="pt-0.5">
                                        <x-status-badge
                                            :status="$item['status']"
                                            :cleared="$item['is_cleared_for_public']"
                                            size="sm"
                                        />
                                    </div>
                                </div>

                                <a
                                    href="{{ $item['edit_url'] }}"
                                    class="admin-glass-pill-btn shrink-0 inline-flex items-center justify-center min-h-[34px] px-3.5 text-[12.5px] font-medium text-navy-900"
                                >
                                    Tinjau
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @elseif ($attention['has_any_content'])
                    <div class="p-5 sm:p-6 my-auto">
                        <x-alert type="success" title="Semua Konten Lolos Kurasi" class="rounded-xl">
                            Seluruh album, highlight Instagram, dan video saat ini sudah berstatus Publik dan memiliki konfirmasi izin publikasi.
                        </x-alert>
                    </div>
                @else
                    <div class="p-5 sm:p-6 my-auto">
                        <x-empty-state
                            icon="folder"
                            :compact="true"
                            title="Belum ada konten perlu ditinjau"
                            description="Konten yang masih berstatus Draft atau belum dicentang izin publikasinya akan muncul otomatis di sini."
                        />
                    </div>
                @endif
            </article>
        </section>
    </div>

    {{-- Payload JSON terstruktur untuk Chart.js (aman saat 0 data) --}}
    <script id="dashboard-charts-data" type="application/json">@json($charts)</script>
@endsection

@push('scripts')
    @vite('resources/js/admin-charts.js')
@endpush
