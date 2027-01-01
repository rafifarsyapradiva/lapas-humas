@extends('layouts.public')

@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@section('og_type', 'website')
@section('og_title', $seo['title'])
@section('og_description', $seo['description'])
@section('twitter_card', 'summary_large_image')
@if ($seo['og_image'] !== '')
    @section('og_image', $seo['og_image'])
    @section('og_image_alt', $seo['og_image_alt'])
@endif

@php
    $buildCategoryUrl = static function (?string $slug) use ($filters): string {
        $params = [];

        if (is_string($slug) && $slug !== '') {
            $params['kategori'] = $slug;
        }

        if ($filters['q'] !== '') {
            $params['q'] = $filters['q'];
        }

        if ($filters['urut'] !== 'terbaru') {
            $params['urut'] = $filters['urut'];
        }

        return route('gallery.index', $params);
    };

    $isAllActive = $activeCategory === null && ! $filters['is_unknown_category'];
    $totalFound = $albums->total();
    $firstAlbumCover = $albums->getCollection()->first()?->cover_url;
    $firstAlbumSrcset = public_image_srcset($firstAlbumCover, [420]);
@endphp

@if (is_string($firstAlbumCover) && $firstAlbumCover !== '')
    @push('head')
        <link
            rel="preload"
            as="image"
            href="{{ $firstAlbumCover }}"
            @if ($firstAlbumSrcset !== null)
                imagesrcset="{{ $firstAlbumSrcset }}"
                imagesizes="(min-width: 1024px) 390px, (min-width: 768px) 46vw, 94vw"
            @endif
            fetchpriority="high"
        >
    @endpush
@endif

@section('content')
    {{-- =========================================================================
         EDITORIAL ARCHIVE HEADER (Breadcrumb, Judul Halaman & Ringkasan Jumlah Album)
         ========================================================================= --}}
    <section
        data-enter
        aria-labelledby="gallery-archive-heading"
        class="public-page-header"
    >
        <div class="editorial-wrap py-10 sm:py-12 lg:py-14">
            {{-- Breadcrumb Navigasi --}}
            <nav aria-label="Breadcrumb" class="mb-5">
                <ol class="flex flex-wrap items-center gap-2 text-[14px] text-ink-muted">
                    <li>
                        <a
                            href="{{ route('home') }}"
                            class="editorial-link text-ink-muted hover:text-navy-900"
                        >
                            Beranda
                        </a>
                    </li>
                    <li aria-hidden="true" class="text-border-strong">/</li>
                    <li aria-current="page" class="font-medium text-navy-900">
                        Foto Acara
                    </li>
                </ol>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-5 lg:gap-8">
                <div class="min-w-0 space-y-3">
                    <p
                        data-enter-item
                        class="inline-flex items-center gap-2.5 text-[13px] font-medium text-gold-dark leading-snug"
                    >
                        <span class="w-6 h-px bg-gold shrink-0" aria-hidden="true"></span>
                        <span>Arsip Dokumentasi Visual</span>
                    </p>

                    <h1
                        id="gallery-archive-heading"
                        data-enter-item
                        style="--enter-delay: 50ms"
                        class="font-editorial text-[clamp(2rem,3vw+1rem,3.125rem)] leading-[1.12] font-normal text-navy-900 break-words"
                    >
                        {{ $settings['gallery_section_title'] }}
                    </h1>

                    @if ($settings['gallery_section_subtitle'] !== '')
                        <p
                            data-enter-item
                            style="--enter-delay: 100ms"
                            class="text-[16px] sm:text-[17px] leading-relaxed text-ink-muted editorial-measure break-words"
                        >
                            {{ $settings['gallery_section_subtitle'] }}
                        </p>
                    @endif
                </div>

                <div
                    data-enter-item
                    data-async-filter-count
                    style="--enter-delay: 140ms"
                    class="liquid-glass-panel ios-bevel-ring shrink-0 inline-flex items-center gap-3.5 self-start lg:self-end rounded-2xl px-5 py-3.5"
                >
                    <span class="font-editorial text-[28px] leading-none text-navy-900 tabular-nums">
                        {{ number_format($totalFound, 0, ',', '.') }}
                    </span>
                    <span class="text-[13px] leading-snug text-ink-muted">
                        @if ($filters['has_active'])
                            Album cocok<br>dengan filter
                        @else
                            Album kegiatan<br>terpublikasi
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================================
         PENCARIAN, FILTER KATEGORI & GRID ARSIP ALBUM (FR-02, FR-07)
         ========================================================================= --}}
    <section
        data-async-filter-section
        aria-label="Daftar arsip album foto"
        class="public-band-mist py-10 sm:py-12 lg:py-16"
    >
        <div class="editorial-wrap space-y-8">
            {{-- Panel Pencarian, Urutan & Filter Kategori (iOS 26/27 Liquid Glass) --}}
            <div data-async-filter-panel class="liquid-glass-panel ios-bevel-ring rounded-3xl p-5 sm:p-6 space-y-5">
                <form
                    data-async-filter-form
                    method="GET"
                    action="{{ route('gallery.index') }}"
                    role="search"
                    aria-label="Pencarian arsip dokumentasi foto"
                    class="relative z-10 grid grid-cols-1 md:grid-cols-12 gap-3 items-end"
                >
                    @if ($filters['kategori'] !== '')
                        <input type="hidden" name="kategori" value="{{ $filters['kategori'] }}">
                    @endif

                    <div class="md:col-span-6 lg:col-span-7">
                        <label for="gallery-search" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                            Cari Judul atau Deskripsi Acara
                        </label>
                        <div class="relative">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-muted"
                                aria-hidden="true"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                    <circle cx="11" cy="11" r="7"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                                </svg>
                            </span>
                            <input
                                id="gallery-search"
                                name="q"
                                type="search"
                                value="{{ $filters['q'] }}"
                                maxlength="100"
                                placeholder="Contoh: batik, kunjungan, hari bakti..."
                                class="liquid-glass-field pl-10 pr-3.5 py-2.5 text-[15px] placeholder:text-ink-muted/70"
                            >
                        </div>
                    </div>

                    <div class="md:col-span-3 lg:col-span-2">
                        <label for="gallery-sort" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                            Urutkan
                        </label>
                        <select
                            id="gallery-sort"
                            name="urut"
                            data-async-filter-sort
                            class="liquid-glass-field px-3.5 py-2.5 pr-10 text-[15px]"
                        >
                            <option value="terbaru" @selected($filters['urut'] === 'terbaru')>Terbaru</option>
                            <option value="terlama" @selected($filters['urut'] === 'terlama')>Terlama</option>
                        </select>
                    </div>

                    <div class="md:col-span-3 lg:col-span-3 flex items-center gap-2">
                        <x-button type="submit" variant="primary" size="md" class="flex-1">
                            Cari
                        </x-button>

                        <span data-async-filter-reset class="{{ $filters['has_active'] ? '' : 'hidden' }} shrink-0">
                            @if ($filters['has_active'])
                                <x-button
                                    variant="secondary"
                                    size="md"
                                    :href="route('gallery.index')"
                                    title="Hapus semua filter aktif"
                                    data-async-filter
                                >
                                    Reset
                                </x-button>
                            @endif
                        </span>
                    </div>
                </form>

                {{-- Pil Filter Kategori Ramah Mobile (iOS 26/27 Liquid Glass Pills) --}}
                @if ($categories->isNotEmpty())
                    <div data-async-filter-pills class="relative z-10 pt-4 border-t border-navy-900/10">
                        <nav aria-label="Filter kategori kegiatan">
                            <div class="editorial-pill-scroll overflow-x-auto pb-1 -mx-1 px-1">
                                <ul class="flex items-center gap-2 min-w-max sm:min-w-0 sm:flex-wrap">
                                    <li>
                                        <a
                                            href="{{ $buildCategoryUrl(null) }}"
                                            data-async-filter
                                            @if ($isAllActive) aria-current="page" @endif
                                            class="inline-flex items-center gap-2 min-h-[40px] px-4 py-1.5 rounded-full text-[14px] font-medium whitespace-nowrap transition-[background-color,color,box-shadow] duration-200 {{ $isAllActive ? 'liquid-glass-pill-active text-white' : 'liquid-glass-pill-idle text-ink-700 hover:text-navy-900' }}"
                                        >
                                            <span>Semua</span>
                                            <span
                                                class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums {{ $isAllActive ? 'bg-white/20 text-white' : 'bg-navy-900/[0.06] text-ink-muted' }}"
                                            >
                                                {{ $totalPublishedAlbums }}
                                            </span>
                                        </a>
                                    </li>

                                    @foreach ($categories as $category)
                                        @php
                                            $isActive = $activeCategory !== null && $activeCategory->id === $category->id;
                                        @endphp
                                        <li>
                                            <a
                                                href="{{ $buildCategoryUrl($category->slug) }}"
                                                data-async-filter
                                                @if ($isActive) aria-current="page" @endif
                                                class="inline-flex items-center gap-2 min-h-[40px] px-4 py-1.5 rounded-full text-[14px] font-medium whitespace-nowrap transition-[background-color,color,box-shadow] duration-200 {{ $isActive ? 'liquid-glass-pill-active text-white' : 'liquid-glass-pill-idle text-ink-700 hover:text-navy-900' }}"
                                            >
                                                <span>{{ $category->name }}</span>
                                                <span
                                                    class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-navy-900/[0.06] text-ink-muted' }}"
                                                >
                                                    {{ (int) $category->published_albums_count }}
                                                </span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </nav>
                    </div>
                @endif
            </div>

            <div data-async-filter-results class="space-y-8">
            {{-- Ringkasan Filter Aktif --}}
            @if ($filters['has_active'] && $albums->isNotEmpty())
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[14px] text-ink-muted">
                    <p>
                        Menampilkan
                        <strong class="font-medium text-navy-900 tabular-nums">{{ number_format($totalFound, 0, ',', '.') }}</strong>
                        album
                        @if ($activeCategory !== null)
                            pada kategori <strong class="font-medium text-navy-900">{{ $activeCategory->name }}</strong>
                        @endif
                        @if ($filters['q'] !== '')
                            untuk kata kunci <strong class="font-medium text-navy-900">&ldquo;{{ $filters['q'] }}&rdquo;</strong>
                        @endif
                        ({{ $filters['urut'] === 'terlama' ? 'urutan terlama' : 'urutan terbaru' }}).
                    </p>

                    <a
                        href="{{ route('gallery.index') }}"
                        data-async-filter
                        class="editorial-link self-start sm:self-auto text-[14px] font-medium text-navy-900 hover:text-navy-700"
                    >
                        Reset semua filter
                    </a>
                </div>
            @endif

            {{-- Grid Kartu Album atau Empty State --}}
            @if ($albums->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7">
                    @foreach ($albums as $album)
                        <div data-reveal-item data-reveal-stagger class="flex">
                            <x-public.album-card :album="$album" heading-level="h2" :priority="$loop->first" class="w-full" />
                        </div>
                    @endforeach
                </div>

                {{-- Pagination Editorial (mempertahankan query string kategori, q, urut) --}}
                <div data-reveal-item>
                    {{ $albums->links('components.editorial-pagination') }}
                </div>
            @else
                <div data-reveal-item class="liquid-glass-empty ios-bevel-ring rounded-3xl">
                @if ($albums->total() > 0 && $albums->currentPage() > $albums->lastPage())
                    <x-empty-state
                        icon="search"
                        title="Halaman tidak ditemukan"
                        :description="'Halaman ' . $albums->currentPage() . ' melebihi total halaman yang tersedia (' . $albums->lastPage() . ' halaman untuk ' . $albums->total() . ' album).'"
                    >
                        <x-button variant="primary" :href="$albums->url($albums->lastPage())">
                            Kembali ke Halaman Terakhir
                        </x-button>
                    </x-empty-state>
                @elseif ($filters['has_active'])
                    @php
                        $emptyParts = [];
                        if ($filters['is_unknown_category']) {
                            $emptyParts[] = 'kategori yang dipilih tidak ditemukan';
                        } elseif ($activeCategory !== null) {
                            $emptyParts[] = 'kategori "' . $activeCategory->name . '"';
                        }
                        if ($filters['q'] !== '') {
                            $emptyParts[] = 'kata kunci "' . $filters['q'] . '"';
                        }
                        $emptyDescription = $emptyParts !== []
                            ? 'Tidak ada album dokumentasi terpublikasi yang sesuai dengan ' . implode(' dan ', $emptyParts) . '.'
                            : 'Tidak ada album dokumentasi yang sesuai dengan filter saat ini.';
                    @endphp
                    <x-empty-state
                        icon="search"
                        title="Album tidak ditemukan"
                        :description="$emptyDescription"
                    >
                        <x-button variant="primary" :href="route('gallery.index')" data-async-filter>
                            Reset Filter
                        </x-button>
                    </x-empty-state>
                @else
                    <x-empty-state
                        icon="photo"
                        title="Belum ada album foto terpublikasi"
                        description="Dokumentasi foto kegiatan yang telah lolos kurasi dan izin publikasi akan tampil di halaman arsip ini."
                    >
                        <x-button variant="outline" :href="route('home')">
                            Kembali ke Beranda
                        </x-button>
                    </x-empty-state>
                @endif
                </div>
            @endif
            </div>
        </div>
    </section>
@endsection
