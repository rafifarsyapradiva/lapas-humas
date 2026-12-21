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

    <div class="space-y-5">
        {{-- Tanggal & Aksi Cepat --}}
        <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-[13.5px] font-medium text-slate-600">
                {{ $todayLabel }}
            </p>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @foreach ($quickActions as $action)
                    <x-button
                        :variant="$action['variant']"
                        size="sm"
                        :href="$action['href']"
                        class="rounded-[10px] {{ $action['variant'] === 'primary' ? 'bg-navy text-white border-navy hover:bg-navy-800' : 'admin-glass-pill-btn text-navy-900 border-navy-900/10' }}"
                    >
                        {{ $action['label'] }}
                    </x-button>
                @endforeach
            </div>
        </section>

        {{-- Peringatan Etika Publikasi --}}
        @if ($attention['total_pending_clearance'] > 0)
            <x-alert type="warning" title="Konten Menunggu Checklist Izin Publikasi" class="rounded-[14px]">
                Ada <strong>{{ $attention['total_pending_clearance'] }}</strong> konten berstatus Publik yang belum dicentang izin publikasinya, sehingga masih disembunyikan dari halaman publik. Periksa daftar <strong>Perlu Ditinjau</strong> di bawah.
            </x-alert>
        @endif

        {{-- 4 Kartu KPI Utama --}}
        <section aria-labelledby="heading-dashboard-metrics">
            <h2 id="heading-dashboard-metrics" class="sr-only">Ringkasan Statistik Konten</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                {{-- KPI 1: Total Album --}}
                <article class="admin-card admin-card-interactive p-5 flex flex-col justify-between gap-3.5">
                    <div>
                        <p class="text-[13px] font-medium text-slate-600">Total Album</p>
                        <p class="mt-1.5 text-[30px] font-semibold text-navy-950 leading-none tracking-tight tabular-nums">
                            {{ number_format($metrics['albums']['total'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-3 border-t border-navy-900/[0.07] text-[12px] text-slate-600 tabular-nums">
                        <span><strong class="font-semibold text-emerald-700">{{ $metrics['albums']['published'] }}</strong> publik</span>
                        <span><strong class="font-semibold text-amber-800">{{ $metrics['albums']['draft'] }}</strong> draft</span>
                        @if ($metrics['albums']['pending_clearance'] > 0)
                            <span><strong class="font-semibold text-red-700">{{ $metrics['albums']['pending_clearance'] }}</strong> belum izin</span>
                        @endif
                    </div>
                </article>

                {{-- KPI 2: Foto Terpublikasi --}}
                <article class="admin-card admin-card-interactive p-5 flex flex-col justify-between gap-3.5">
                    <div>
                        <p class="text-[13px] font-medium text-slate-600">Foto Terpublikasi</p>
                        <p class="mt-1.5 text-[30px] font-semibold text-navy-950 leading-none tracking-tight tabular-nums">
                            {{ number_format($metrics['photos']['published'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-3 border-t border-navy-900/[0.07] text-[12px] text-slate-600 tabular-nums">
                        <span><strong class="font-semibold text-navy-950">{{ number_format($metrics['photos']['total'], 0, ',', '.') }}</strong> tersimpan</span>
                        @if ($metrics['photos']['unpublished'] > 0)
                            <span><strong class="font-semibold text-amber-800">{{ $metrics['photos']['unpublished'] }}</strong> draft</span>
                        @endif
                    </div>
                </article>

                {{-- KPI 3: Highlight Instagram --}}
                <article class="admin-card admin-card-interactive p-5 flex flex-col justify-between gap-3.5">
                    <div>
                        <p class="text-[13px] font-medium text-slate-600">Highlight Instagram</p>
                        <p class="mt-1.5 text-[30px] font-semibold text-navy-950 leading-none tracking-tight tabular-nums">
                            {{ number_format($metrics['instagram']['total'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-3 border-t border-navy-900/[0.07] text-[12px] text-slate-600 tabular-nums">
                        <span><strong class="font-semibold text-emerald-700">{{ $metrics['instagram']['published'] }}</strong> publik</span>
                        <span><strong class="font-semibold text-amber-800">{{ $metrics['instagram']['draft'] }}</strong> draft</span>
                        @if ($metrics['instagram']['pending_clearance'] > 0)
                            <span><strong class="font-semibold text-red-700">{{ $metrics['instagram']['pending_clearance'] }}</strong> belum izin</span>
                        @endif
                    </div>
                </article>

                {{-- KPI 4: Video Karya --}}
                <article class="admin-card admin-card-interactive p-5 flex flex-col justify-between gap-3.5">
                    <div>
                        <p class="text-[13px] font-medium text-slate-600">Video Karya</p>
                        <p class="mt-1.5 text-[30px] font-semibold text-navy-950 leading-none tracking-tight tabular-nums">
                            {{ number_format($metrics['videos']['total'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-3 border-t border-navy-900/[0.07] text-[12px] text-slate-600 tabular-nums">
                        <span><strong class="font-semibold text-emerald-700">{{ $metrics['videos']['published'] }}</strong> publik</span>
                        <span><strong class="font-semibold text-amber-800">{{ $metrics['videos']['draft'] }}</strong> draft</span>
                        @if ($metrics['videos']['featured'] > 0)
                            <span><strong class="font-semibold text-gold-dark">{{ $metrics['videos']['featured'] }}</strong> unggulan</span>
                        @endif
                    </div>
                </article>
            </div>
        </section>

        {{-- Grafik Utama (8 / 4) --}}
        <section aria-labelledby="heading-dashboard-charts" class="grid grid-cols-1 xl:grid-cols-12 gap-4">
            <h2 id="heading-dashboard-charts" class="sr-only">Visualisasi Statistik Dokumentasi</h2>

            <article class="xl:col-span-8 admin-card p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Tren Publikasi Bulanan
                        </h3>
                        <p class="mt-0.5 text-[12.5px] text-slate-500">
                            Publik &amp; lolos izin per bulan
                        </p>
                    </div>

                    @if ($trendChart['hasData'])
                        <div class="admin-segmented self-start shrink-0" role="group" aria-label="Rentang waktu tren publikasi">
                            <button
                                type="button"
                                data-trend-range="6"
                                aria-pressed="false"
                                class="min-h-[30px] px-3 rounded-[7px] text-[12px] font-medium text-slate-600 hover:text-navy-950 transition-colors duration-150 cursor-pointer"
                            >
                                6 Bulan
                            </button>
                            <button
                                type="button"
                                data-trend-range="12"
                                aria-pressed="true"
                                class="min-h-[30px] px-3 rounded-[7px] text-[12px] font-semibold bg-white/95 text-navy-950 shadow-xs transition-colors duration-150 cursor-pointer"
                            >
                                12 Bulan
                            </button>
                        </div>
                    @endif
                </div>

                @if ($trendChart['hasData'])
                    <div class="relative h-[280px] sm:h-[300px] w-full">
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
                        description="Tren bulanan muncul otomatis setelah ada konten yang diterbitkan."
                        class="my-auto"
                    />
                @endif
            </article>

            <article class="xl:col-span-4 admin-card p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Distribusi per Kategori
                        </h3>
                        <p class="mt-0.5 text-[12.5px] text-slate-500">
                            Album dan foto tiap kategori
                        </p>
                    </div>

                    @if ($categoryChart['hasData'])
                        <div class="admin-segmented self-start shrink-0" role="group" aria-label="Mode tampilan grafik distribusi kategori">
                            <button
                                type="button"
                                data-category-chart-mode="bar"
                                aria-pressed="true"
                                class="min-h-[30px] px-2.5 rounded-[7px] text-[12px] font-semibold bg-white/95 text-navy-950 shadow-xs transition-colors duration-150 cursor-pointer"
                            >
                                Batang
                            </button>
                            <button
                                type="button"
                                data-category-chart-mode="doughnut"
                                aria-pressed="false"
                                class="min-h-[30px] px-2.5 rounded-[7px] text-[12px] font-medium text-slate-600 hover:text-navy-950 transition-colors duration-150 cursor-pointer"
                            >
                                Proporsi
                            </button>
                        </div>
                    @endif
                </div>

                @if ($categoryChart['hasData'])
                    <div class="relative h-[280px] sm:h-[300px] w-full">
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
                        description="Sebaran album dan foto muncul setelah album pertama ditambahkan."
                        class="my-auto"
                    />
                @endif
            </article>
        </section>

        {{-- Interaksi Publik & Album Terpopuler --}}
        <section aria-labelledby="heading-dashboard-engagement" class="grid grid-cols-1 xl:grid-cols-12 gap-4">
            <h2 id="heading-dashboard-engagement" class="sr-only">Analitik Kunjungan Album dan Klik Menuju Instagram</h2>

            <article class="xl:col-span-7 admin-card p-5 sm:p-6 flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Perbandingan Interaksi Publik
                        </h3>
                        <p class="mt-0.5 text-[12.5px] text-slate-500">
                            Kunjungan album &amp; klik Instagram
                        </p>
                    </div>

                    @if ($engagementChart['hasData'] && $engagementChart['hasInstagramClicks'])
                        <div class="admin-segmented self-start shrink-0" role="group" aria-label="Mode tampilan grafik interaksi publik">
                            <button
                                type="button"
                                data-engagement-mode="comparison"
                                aria-pressed="true"
                                class="min-h-[30px] px-3 rounded-[7px] text-[12px] font-semibold bg-white/95 text-navy-950 shadow-xs transition-colors duration-150 cursor-pointer"
                            >
                                Perbandingan
                            </button>
                            <button
                                type="button"
                                data-engagement-mode="instagram"
                                aria-pressed="false"
                                class="min-h-[30px] px-3 rounded-[7px] text-[12px] font-medium text-slate-600 hover:text-navy-950 transition-colors duration-150 cursor-pointer"
                            >
                                Klik Instagram
                            </button>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                    <div class="admin-glass-inset px-4 py-3">
                        <p class="text-[12px] font-medium text-slate-600">Total Klik Menuju Instagram</p>
                        <p class="mt-1 text-[24px] font-semibold text-navy-950 leading-none tracking-tight tabular-nums">
                            {{ number_format($engagement['instagram_total_clicks'], 0, ',', '.') }}
                        </p>
                        <p class="mt-1.5 text-[11.5px] text-slate-500 truncate">
                            Highlight {{ number_format($engagement['instagram_highlight_clicks'], 0, ',', '.') }} &middot; {{ $instagramHandle }} {{ number_format($engagement['instagram_profile_clicks'], 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="admin-glass-inset px-4 py-3">
                        <p class="text-[12px] font-medium text-slate-600">Total Kunjungan Album</p>
                        <p class="mt-1 text-[24px] font-semibold text-navy-950 leading-none tracking-tight tabular-nums">
                            {{ number_format($engagement['total_album_views'], 0, ',', '.') }}
                        </p>
                        <p class="mt-1.5 text-[11.5px] text-slate-500 truncate tabular-nums">
                            {{ $topViewedAlbums->count() }} album teratas tercatat
                        </p>
                    </div>
                </div>

                @if ($engagementChart['hasData'])
                    <div class="relative h-[240px] sm:h-[260px] w-full mt-auto">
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
                        description="Data muncul otomatis saat pengunjung membuka album atau mengklik tautan Instagram."
                        class="my-auto"
                    />
                @endif
            </article>

            <article class="xl:col-span-5 admin-card overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex items-center justify-between gap-3">
                    <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Album Paling Banyak Dilihat
                    </h3>
                    <span class="text-[12px] font-medium text-slate-500 tabular-nums shrink-0">
                        Top {{ $topViewedAlbums->count() }}
                    </span>
                </div>

                @if ($topViewedAlbums->isNotEmpty())
                    <ol class="divide-y divide-navy-900/[0.06] flex-1">
                        @foreach ($topViewedAlbums as $rankIndex => $popularAlbum)
                            @php
                                $viewPercent = $maxAlbumViews > 0
                                    ? min(100, (int) round(((int) $popularAlbum->views_count / $maxAlbumViews) * 100))
                                    : 0;
                            @endphp
                            <li class="px-5 py-3.5 sm:px-6 hover:bg-white/40 transition-colors duration-150">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3 min-w-0 flex-1">
                                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-[12px] font-semibold tabular-nums mt-0.5 {{ $rankIndex === 0 ? 'bg-gold/18 text-gold-dark' : 'bg-navy-900/[0.06] text-slate-600' }}">
                                            {{ $rankIndex + 1 }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[13.5px] font-semibold text-navy-950 leading-snug truncate" title="{{ $popularAlbum->title }}">
                                                {{ $popularAlbum->title }}
                                            </p>
                                            <p class="mt-0.5 text-[12px] text-slate-500">
                                                {{ $popularAlbum->category_name ?? 'Dokumentasi' }} &middot; <span class="tabular-nums">{{ $popularAlbum->photos_count }} foto</span>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <p class="text-[14.5px] font-semibold text-navy-950 leading-none tabular-nums">
                                            {{ number_format((int) $popularAlbum->views_count, 0, ',', '.') }}
                                        </p>
                                        <p class="mt-1 text-[11px] text-slate-500">kunjungan</p>
                                    </div>
                                </div>

                                <div class="mt-2.5 pl-9 flex items-center gap-3">
                                    <div class="h-1 flex-1 rounded-full bg-navy-900/[0.07] overflow-hidden" aria-hidden="true">
                                        <div
                                            class="h-full rounded-full {{ $rankIndex === 0 ? 'bg-gold' : 'bg-navy-700/65' }}"
                                            style="width: {{ $viewPercent }}%"
                                        ></div>
                                    </div>
                                    <div class="flex items-center gap-2.5 shrink-0 text-[11.5px] font-medium">
                                        <a
                                            href="{{ route('gallery.show', ['slug' => $popularAlbum->slug]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-teal-dark hover:text-navy-950 transition-colors"
                                        >
                                            Publik
                                        </a>
                                        <a
                                            href="{{ $resolveAlbumEditHref($popularAlbum->id) }}"
                                            class="text-slate-500 hover:text-navy-950 transition-colors"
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
                            description="Daftar ini terisi otomatis saat pengunjung membuka detail album publik."
                        />
                    </div>
                @endif
            </article>
        </section>

        {{-- 5 Album Terbaru & Antrean Tinjauan --}}
        <section aria-labelledby="heading-dashboard-activity" class="grid grid-cols-1 xl:grid-cols-12 gap-4">
            <h2 id="heading-dashboard-activity" class="sr-only">Aktivitas Terbaru dan Pengingat Kelayakan Tayang</h2>

            <article class="xl:col-span-7 admin-card overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            5 Album Terbaru
                        </h3>
                        <p class="mt-0.5 text-[12.5px] text-slate-500">
                            Berdasarkan tanggal kegiatan terakhir
                        </p>
                    </div>
                    <a
                        href="{{ $albumsIndexHref }}"
                        class="text-[12.5px] font-semibold text-navy-900 hover:text-teal-dark transition-colors shrink-0"
                    >
                        Kelola Semua &rarr;
                    </a>
                </div>

                @if ($recentAlbums->isNotEmpty())
                    <ul class="divide-y divide-navy-900/[0.06]">
                        @foreach ($recentAlbums as $album)
                            <li class="px-5 py-3.5 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-white/40 transition-colors duration-150">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <p class="text-[14px] font-semibold text-navy-950 leading-snug">
                                        {{ $album->title }}
                                    </p>
                                    <p class="text-[12.5px] text-slate-500">
                                        {{ $album->category?->name ?? 'Tanpa Kategori' }}
                                        &middot; {{ $album->formatted_event_date ?? '-' }}
                                        &middot; <span class="tabular-nums">{{ $album->photos_count }} foto</span>
                                    </p>
                                    <div class="pt-0.5">
                                        <x-status-badge
                                            :status="$album->status"
                                            :cleared="$album->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </div>
                                </div>

                                <div class="shrink-0 self-start sm:self-center">
                                    <a
                                        href="{{ $resolveAlbumEditHref($album->id) }}"
                                        class="admin-glass-pill-btn inline-flex items-center justify-center min-h-[34px] px-3.5 text-[12.5px] font-medium text-navy-900"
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
                            description="Buat album pertama untuk mulai mengarsipkan foto kegiatan."
                        >
                            <x-button variant="primary" size="sm" :href="$quickActions[0]['href']">
                                {{ $quickActions[0]['label'] }}
                            </x-button>
                        </x-empty-state>
                    </div>
                @endif
            </article>

            <article class="xl:col-span-5 admin-card overflow-hidden flex flex-col">
                <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Perlu Ditinjau
                        </h3>
                        <p class="mt-0.5 text-[12.5px] text-slate-500">
                            Draft &amp; izin belum diverifikasi
                        </p>
                    </div>
                    <span class="text-[12px] font-semibold tabular-nums shrink-0 {{ $attention['total_pending'] > 0 ? 'text-amber-800' : 'text-emerald-700' }}">
                        {{ $attention['total_pending'] }} item
                    </span>
                </div>

                @if ($attention['items']->isNotEmpty())
                    <div class="px-5 py-2 sm:px-6 bg-white/35 border-b border-navy-900/[0.07] flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] font-medium tabular-nums">
                        <span class="text-amber-800">{{ $attention['total_draft'] }} draft</span>
                        <span class="text-red-700">{{ $attention['total_pending_clearance'] }} belum izin tayang</span>
                    </div>

                    <ul class="divide-y divide-navy-900/[0.06] flex-1">
                        @foreach ($attention['items'] as $item)
                            <li class="px-5 py-3.5 sm:px-6 flex items-start justify-between gap-3 hover:bg-white/40 transition-colors duration-150">
                                <div class="min-w-0 space-y-1">
                                    <span class="text-[11.5px] font-medium text-slate-500">
                                        {{ $item['type_label'] }}
                                    </span>
                                    <p class="text-[13.5px] font-semibold text-navy-950 leading-snug break-words">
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
                                    class="admin-glass-pill-btn shrink-0 inline-flex items-center justify-center min-h-[34px] px-3 text-[12.5px] font-medium text-navy-900"
                                >
                                    Tinjau
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @elseif ($attention['has_any_content'])
                    <div class="p-5 sm:p-6 my-auto">
                        <x-alert type="success" title="Semua Konten Lolos Kurasi" class="rounded-[12px]">
                            Seluruh album, highlight Instagram, dan video sudah berstatus Publik dan terverifikasi izin publikasinya.
                        </x-alert>
                    </div>
                @else
                    <div class="p-5 sm:p-6 my-auto">
                        <x-empty-state
                            icon="folder"
                            :compact="true"
                            title="Belum ada konten perlu ditinjau"
                            description="Konten Draft atau belum berizin akan muncul otomatis di sini."
                        />
                    </div>
                @endif
            </article>
        </section>
    </div>

    <script id="dashboard-charts-data" type="application/json">@json($charts)</script>
@endsection

@push('scripts')
    @vite('resources/js/admin-charts.js')
@endpush
