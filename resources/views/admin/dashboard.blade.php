@extends('layouts.admin')

@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan statistik dokumentasi publik, tren bulanan, dan status kelayakan tayang.')

@section('header_actions')
    @foreach ($quickActions as $action)
        <x-button :variant="$action['variant']" size="sm" :href="$action['href']">
            {{ $action['label'] }}
        </x-button>
    @endforeach
@endsection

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
    @endphp

    <div class="space-y-6">
        {{-- Peringatan Etika Publikasi (hanya muncul bila ada konten berstatus Publik namun belum dicentang izin) --}}
        @if ($attention['total_pending_clearance'] > 0)
            <x-alert type="warning" title="Konten Menunggu Checklist Izin Publikasi">
                Terdapat <strong>{{ $attention['total_pending_clearance'] }}</strong> konten berstatus Publik yang belum dicentang verifikasi izin publikasinya, sehingga otomatis masih disembunyikan dari halaman publik. Tinjau pada panel <strong>Perlu Ditinjau</strong> di bawah.
            </x-alert>
        @endif

        {{-- 4 Kartu Metrik Ringkas --}}
        <section aria-labelledby="heading-dashboard-metrics">
            <h2 id="heading-dashboard-metrics" class="sr-only">Ringkasan Statistik Konten</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                {{-- Metrik 1: Total Album --}}
                <article class="rounded-lg border border-hairline bg-surface p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-ink-muted">Total Album Acara</p>
                            <p class="mt-2 font-editorial text-[34px] font-medium text-navy-900 leading-none tabular-nums">
                                {{ number_format($metrics['albums']['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-navy-50 text-navy-900 border border-navy-100" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <circle cx="8.5" cy="10" r="1.5"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                            </svg>
                        </span>
                    </div>
                    <div class="pt-3 border-t border-hairline flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px]">
                        <span class="inline-flex items-center gap-1.5 font-medium text-success">
                            <span class="h-1.5 w-1.5 rounded-full bg-success" aria-hidden="true"></span>
                            {{ $metrics['albums']['published'] }} Publik
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium text-warning">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                            {{ $metrics['albums']['draft'] }} Draft
                        </span>
                        @if ($metrics['albums']['pending_clearance'] > 0)
                            <span class="inline-flex items-center gap-1.5 font-medium text-danger">
                                <span class="h-1.5 w-1.5 rounded-full bg-danger" aria-hidden="true"></span>
                                {{ $metrics['albums']['pending_clearance'] }} Belum Izin
                            </span>
                        @endif
                    </div>
                </article>

                {{-- Metrik 2: Total Foto Terpublikasi --}}
                <article class="rounded-lg border border-hairline bg-surface p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-ink-muted">Foto Terpublikasi</p>
                            <p class="mt-2 font-editorial text-[34px] font-medium text-navy-900 leading-none tabular-nums">
                                {{ number_format($metrics['photos']['published'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-gold-soft text-gold-dark border border-gold/25" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h3l1.5-2h7L17 7h3a1.5 1.5 0 011.5 1.5v9A1.5 1.5 0 0120 19H4a1.5 1.5 0 01-1.5-1.5v-9A1.5 1.5 0 014 7z"/>
                                <circle cx="12" cy="13" r="3.25"/>
                            </svg>
                        </span>
                    </div>
                    <div class="pt-3 border-t border-hairline flex flex-wrap items-center justify-between gap-2 text-[13px] text-ink-muted">
                        <span>Total tersimpan: <strong class="font-medium text-ink-900 tabular-nums">{{ number_format($metrics['photos']['total'], 0, ',', '.') }}</strong></span>
                        @if ($metrics['photos']['unpublished'] > 0)
                            <span class="text-warning font-medium tabular-nums">{{ $metrics['photos']['unpublished'] }} di Draft</span>
                        @endif
                    </div>
                </article>

                {{-- Metrik 3: Highlight Instagram --}}
                <article class="rounded-lg border border-hairline bg-surface p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-ink-muted">Highlight Instagram</p>
                            <p class="mt-2 font-editorial text-[34px] font-medium text-navy-900 leading-none tabular-nums">
                                {{ number_format($metrics['instagram']['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-teal-soft text-teal-dark border border-teal-border" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                <circle cx="12" cy="12" r="4"/>
                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                            </svg>
                        </span>
                    </div>
                    <div class="pt-3 border-t border-hairline flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px]">
                        <span class="inline-flex items-center gap-1.5 font-medium text-success">
                            <span class="h-1.5 w-1.5 rounded-full bg-success" aria-hidden="true"></span>
                            {{ $metrics['instagram']['published'] }} Publik
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium text-warning">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                            {{ $metrics['instagram']['draft'] }} Draft
                        </span>
                        @if ($metrics['instagram']['pending_clearance'] > 0)
                            <span class="inline-flex items-center gap-1.5 font-medium text-danger">
                                <span class="h-1.5 w-1.5 rounded-full bg-danger" aria-hidden="true"></span>
                                {{ $metrics['instagram']['pending_clearance'] }} Belum Izin
                            </span>
                        @endif
                    </div>
                </article>

                {{-- Metrik 4: Video Karya --}}
                <article class="rounded-lg border border-hairline bg-surface p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-ink-muted">Video Karya</p>
                            <p class="mt-2 font-editorial text-[34px] font-medium text-navy-900 leading-none tabular-nums">
                                {{ number_format($metrics['videos']['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-warm-stone text-navy-900 border border-hairline" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                            </svg>
                        </span>
                    </div>
                    <div class="pt-3 border-t border-hairline flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px]">
                        <span class="inline-flex items-center gap-1.5 font-medium text-success">
                            <span class="h-1.5 w-1.5 rounded-full bg-success" aria-hidden="true"></span>
                            {{ $metrics['videos']['published'] }} Publik
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium text-warning">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                            {{ $metrics['videos']['draft'] }} Draft
                        </span>
                        @if ($metrics['videos']['featured'] > 0)
                            <span class="inline-flex items-center gap-1.5 font-medium text-gold-dark">
                                <span class="h-1.5 w-1.5 rounded-full bg-gold-dark" aria-hidden="true"></span>
                                {{ $metrics['videos']['featured'] }} Unggulan
                            </span>
                        @endif
                    </div>
                </article>
            </div>
        </section>

        {{-- Baris Metrik Interaksi Publik Fase 2 (Klik Instagram & Kunjungan Album) --}}
        <section aria-labelledby="heading-dashboard-engagement-metrics">
            <h2 id="heading-dashboard-engagement-metrics" class="sr-only">Ringkasan Interaksi Pengunjung Publik</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Kartu Total Klik Menuju Instagram --}}
                <article class="rounded-lg border border-hairline bg-surface p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-ink-muted">Total Klik Menuju Instagram</p>
                            <p class="mt-2 font-editorial text-[34px] font-medium text-navy-900 leading-none tabular-nums">
                                {{ number_format($engagement['instagram_total_clicks'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-teal-soft text-teal-dark border border-teal-border" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5M10 14L19 5"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 13v5a1 1 0 01-1 1H6a1 1 0 01-1-1V6a1 1 0 011-1h5"/>
                            </svg>
                        </span>
                    </div>
                    <div class="pt-3 border-t border-hairline flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px] text-ink-muted">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                            <span>Postingan Highlight: <strong class="font-medium text-ink-900 tabular-nums">{{ number_format($engagement['instagram_highlight_clicks'], 0, ',', '.') }}</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>Profil {{ $instagramHandle }}: <strong class="font-medium text-ink-900 tabular-nums">{{ number_format($engagement['instagram_profile_clicks'], 0, ',', '.') }}</strong></span>
                        </span>
                    </div>
                </article>

                {{-- Kartu Total Kunjungan Album --}}
                <article class="rounded-lg border border-hairline bg-surface p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-ink-muted">Total Kunjungan Album</p>
                            <p class="mt-2 font-editorial text-[34px] font-medium text-navy-900 leading-none tabular-nums">
                                {{ number_format($engagement['total_album_views'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-navy-50 text-navy-900 border border-navy-100" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </span>
                    </div>
                    <div class="pt-3 border-t border-hairline flex flex-wrap items-center justify-between gap-2 text-[13px] text-ink-muted">
                        <span>Akumulasi kunjungan detail album publik (<code class="font-mono text-[12px]">views_count</code>).</span>
                        <span class="text-navy-900 font-medium tabular-nums">{{ $topViewedAlbums->count() }} album teratas aktif</span>
                    </div>
                </article>
            </div>
        </section>

        {{-- 2 Grafik Interaktif Chart.js --}}
        <section aria-labelledby="heading-dashboard-charts" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <h2 id="heading-dashboard-charts" class="sr-only">Visualisasi Statistik Dokumentasi</h2>

            {{-- Grafik 1: Distribusi Album & Foto per Kategori --}}
            <article class="xl:col-span-6 rounded-lg border border-hairline bg-surface p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-5">
                    <div>
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Distribusi per Kategori
                        </h3>
                        <p class="mt-0.5 text-[13px] text-ink-muted">
                            Sebaran album dan total foto di tiap kategori kegiatan.
                        </p>
                    </div>

                    @if ($categoryChart['hasData'])
                        <div class="inline-flex rounded-md border border-hairline bg-warm-paper p-0.5 self-start shrink-0" role="group" aria-label="Mode tampilan grafik distribusi kategori">
                            <button
                                type="button"
                                data-category-chart-mode="bar"
                                aria-pressed="true"
                                class="min-h-[44px] sm:min-h-[36px] px-3 rounded-[5px] text-[13px] font-medium bg-navy text-white transition-colors duration-150 cursor-pointer"
                            >
                                Batang
                            </button>
                            <button
                                type="button"
                                data-category-chart-mode="doughnut"
                                aria-pressed="false"
                                class="min-h-[44px] sm:min-h-[36px] px-3 rounded-[5px] text-[13px] font-medium text-ink-700 hover:text-navy-900 transition-colors duration-150 cursor-pointer"
                            >
                                Proporsi
                            </button>
                        </div>
                    @endif
                </div>

                @if ($categoryChart['hasData'])
                    <div class="relative h-[280px] sm:h-[310px] w-full">
                        <canvas
                            id="chart-category-distribution"
                            role="img"
                            aria-label="Grafik distribusi jumlah album dan foto per kategori kegiatan"
                        ></canvas>
                    </div>

                    {{-- Ringkasan tekstual untuk pembaca layar --}}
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

            {{-- Grafik 2: Tren Publikasi Bulanan --}}
            <article class="xl:col-span-6 rounded-lg border border-hairline bg-surface p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-5">
                    <div>
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Tren Publikasi Bulanan
                        </h3>
                        <p class="mt-0.5 text-[13px] text-ink-muted">
                            Konten berstatus Publik &amp; lolos izin tayang per bulan.
                        </p>
                    </div>

                    @if ($trendChart['hasData'])
                        <div class="inline-flex rounded-md border border-hairline bg-warm-paper p-0.5 self-start shrink-0" role="group" aria-label="Rentang waktu tren publikasi">
                            <button
                                type="button"
                                data-trend-range="6"
                                aria-pressed="false"
                                class="min-h-[44px] sm:min-h-[36px] px-3 rounded-[5px] text-[13px] font-medium text-ink-700 hover:text-navy-900 transition-colors duration-150 cursor-pointer"
                            >
                                6 Bulan
                            </button>
                            <button
                                type="button"
                                data-trend-range="12"
                                aria-pressed="true"
                                class="min-h-[44px] sm:min-h-[36px] px-3 rounded-[5px] text-[13px] font-medium bg-navy text-white transition-colors duration-150 cursor-pointer"
                            >
                                12 Bulan
                            </button>
                        </div>
                    @endif
                </div>

                @if ($trendChart['hasData'])
                    <div class="relative h-[280px] sm:h-[310px] w-full">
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
        </section>

        {{-- Analitik Interaksi Fase 2: Grafik Perbandingan Interaksi (Chart.js) & Album Paling Banyak Dilihat --}}
        <section aria-labelledby="heading-dashboard-engagement" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <h2 id="heading-dashboard-engagement" class="sr-only">Analitik Kunjungan Album dan Klik Menuju Instagram</h2>

            {{-- Kiri: Grafik Chart.js Perbandingan Interaksi --}}
            <article class="xl:col-span-7 rounded-lg border border-hairline bg-surface p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-5">
                    <div>
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Perbandingan Interaksi Publik
                        </h3>
                        <p class="mt-0.5 text-[13px] text-ink-muted">
                            Perbandingan kunjungan album terpopuler dengan klik menuju kanal Instagram.
                        </p>
                    </div>

                    @if ($engagementChart['hasData'] && $engagementChart['hasInstagramClicks'])
                        <div class="inline-flex rounded-md border border-hairline bg-warm-paper p-0.5 self-start shrink-0" role="group" aria-label="Mode tampilan grafik interaksi publik">
                            <button
                                type="button"
                                data-engagement-mode="comparison"
                                aria-pressed="true"
                                class="min-h-[44px] sm:min-h-[36px] px-3 rounded-[5px] text-[13px] font-medium bg-navy text-white transition-colors duration-150 cursor-pointer"
                            >
                                Perbandingan
                            </button>
                            <button
                                type="button"
                                data-engagement-mode="instagram"
                                aria-pressed="false"
                                class="min-h-[44px] sm:min-h-[36px] px-3 rounded-[5px] text-[13px] font-medium text-ink-700 hover:text-navy-900 transition-colors duration-150 cursor-pointer"
                            >
                                Klik Instagram
                            </button>
                        </div>
                    @endif
                </div>

                @if ($engagementChart['hasData'])
                    <div class="relative h-[290px] sm:h-[320px] w-full">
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
            <article class="xl:col-span-5 rounded-lg border border-hairline bg-surface overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-hairline flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Album Paling Banyak Dilihat
                        </h3>
                        <p class="mt-0.5 text-[13px] text-ink-muted">
                            5 album dokumentasi publik dengan jumlah kunjungan tertinggi.
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-1 text-[13px] font-medium text-navy-900 tabular-nums shrink-0">
                        Top {{ $topViewedAlbums->count() }}
                    </span>
                </div>

                @if ($topViewedAlbums->isNotEmpty())
                    <ol class="divide-y divide-hairline">
                        @foreach ($topViewedAlbums as $rankIndex => $popularAlbum)
                            <li class="px-5 py-3.5 sm:px-6 flex items-start justify-between gap-3 hover:bg-warm-paper/60 transition-colors duration-150">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md border {{ $rankIndex === 0 ? 'border-gold/50 bg-gold-soft text-gold-dark' : 'border-hairline bg-warm-paper text-ink-muted' }} text-[12px] font-semibold tabular-nums mt-0.5">
                                        #{{ $rankIndex + 1 }}
                                    </span>
                                    <div class="min-w-0 space-y-1">
                                        <p class="text-[14px] font-medium text-ink-900 leading-snug break-words">
                                            {{ $popularAlbum->title }}
                                        </p>
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12px] text-ink-muted">
                                            <span>{{ $popularAlbum->category_name ?? 'Dokumentasi' }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                            <span class="tabular-nums">{{ $popularAlbum->photos_count }} foto</span>
                                        </div>
                                        <div class="flex items-center gap-3 pt-0.5 text-[12px]">
                                            <a
                                                href="{{ route('gallery.show', ['slug' => $popularAlbum->slug]) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="editorial-link font-medium text-teal-dark hover:text-navy-900"
                                            >
                                                Lihat Publik
                                            </a>
                                            <a
                                                href="{{ $resolveAlbumEditHref($popularAlbum->id) }}"
                                                class="editorial-link font-medium text-ink-muted hover:text-navy-900"
                                            >
                                                Edit Album
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="shrink-0 text-right">
                                    <p class="font-editorial text-[20px] font-medium text-navy-900 leading-none tabular-nums">
                                        {{ number_format((int) $popularAlbum->views_count, 0, ',', '.') }}
                                    </p>
                                    <p class="mt-1 text-[11px] text-ink-muted">kunjungan</p>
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
        <section aria-labelledby="heading-dashboard-activity" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <h2 id="heading-dashboard-activity" class="sr-only">Aktivitas Terbaru dan Pengingat Kelayakan Tayang</h2>

            {{-- Kiri: 5 Album Terbaru --}}
            <article class="xl:col-span-7 rounded-lg border border-hairline bg-surface overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-hairline flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            5 Album Terbaru
                        </h3>
                        <p class="mt-0.5 text-[13px] text-ink-muted">
                            Diurutkan berdasarkan tanggal pelaksanaan kegiatan terakhir.
                        </p>
                    </div>
                    <a
                        href="{{ $albumsIndexHref }}"
                        class="editorial-link text-[13px] font-medium text-navy-900 shrink-0"
                    >
                        Kelola Semua &rarr;
                    </a>
                </div>

                @if ($recentAlbums->isNotEmpty())
                    <ul class="divide-y divide-hairline">
                        @foreach ($recentAlbums as $album)
                            <li class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-warm-paper/60 transition-colors duration-150">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-[15px] font-medium text-ink-900 leading-snug">
                                            {{ $album->title }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[13px] text-ink-muted">
                                        <span>{{ $album->category?->name ?? 'Tanpa Kategori' }}</span>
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

                                <div class="shrink-0 self-start sm:self-center">
                                    <x-button
                                        variant="outline"
                                        size="sm"
                                        :href="$resolveAlbumEditHref($album->id)"
                                    >
                                        Edit
                                    </x-button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="p-5 sm:p-6">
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
            <article class="xl:col-span-5 rounded-lg border border-hairline bg-surface overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-hairline flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-editorial text-xl font-medium text-navy-900">
                            Perlu Ditinjau
                        </h3>
                        <p class="mt-0.5 text-[13px] text-ink-muted">
                            Pengingat konten Draft atau belum terverifikasi izin publikasi.
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full border border-hairline bg-warm-paper px-2.5 py-1 text-[13px] font-medium text-navy-900 tabular-nums shrink-0">
                        {{ $attention['total_pending'] }} item
                    </span>
                </div>

                @if ($attention['items']->isNotEmpty())
                    <div class="px-5 py-3 sm:px-6 bg-warm-paper/70 border-b border-hairline flex flex-wrap items-center gap-4 text-[13px]">
                        <span class="text-warning font-medium tabular-nums">
                            {{ $attention['total_draft'] }} berstatus Draft
                        </span>
                        <span class="text-danger font-medium tabular-nums">
                            {{ $attention['total_pending_clearance'] }} belum izin tayang
                        </span>
                    </div>

                    <ul class="divide-y divide-hairline">
                        @foreach ($attention['items'] as $item)
                            <li class="px-5 py-3.5 sm:px-6 flex items-start justify-between gap-3 hover:bg-warm-paper/60 transition-colors duration-150">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded bg-navy-50 px-2 py-0.5 text-[12px] font-medium text-navy-800">
                                            {{ $item['type_label'] }}
                                        </span>
                                        @if ($item['needs_urgent_clearance'])
                                            <span class="text-[12px] font-semibold text-danger">
                                                Tersembunyi hingga izin dicentang
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[14px] font-medium text-ink-900 leading-snug break-words">
                                        {{ $item['title'] }}
                                    </p>
                                    @if ($item['subtitle'] !== '')
                                        <p class="text-[12px] text-ink-muted">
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
                                    class="shrink-0 inline-flex items-center min-h-[44px] sm:min-h-[38px] px-3 rounded-md border border-hairline bg-surface text-[13px] font-medium text-navy-900 hover:bg-warm-stone transition-colors duration-150"
                                >
                                    Tinjau
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @elseif ($attention['has_any_content'])
                    <div class="p-5 sm:p-6 my-auto">
                        <x-alert type="success" title="Semua Konten Lolos Kurasi">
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
