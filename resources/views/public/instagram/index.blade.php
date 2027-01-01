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

@push('scripts')
    @vite(['resources/js/public-instagram.js'])
@endpush

@php
    $highlights = $instagram['highlights'];
    $totalFound = $highlights->total();
    $isAllActive = $activeType === null && ! $filters['is_unknown_type'];
    $firstHighlightThumb = $highlights->getCollection()->first()?->thumbnail_url;
    $firstHighlightSrcset = public_image_srcset($firstHighlightThumb, [420]);

    $buildTypeUrl = static function (?string $typeValue) use ($filters): string {
        $params = [];

        if (is_string($typeValue) && $typeValue !== '') {
            $params['tipe'] = $typeValue;
        }

        if ($filters['q'] !== '') {
            $params['q'] = $filters['q'];
        }

        if ($filters['urut'] !== 'kurasi') {
            $params['urut'] = $filters['urut'];
        }

        return route('instagram.index', $params);
    };

    $sortLabels = [
        'kurasi' => 'urutan kurasi',
        'terbaru' => 'urutan terbaru',
        'terlama' => 'urutan terlama',
    ];
@endphp

@if (is_string($firstHighlightThumb) && $firstHighlightThumb !== '')
    @push('head')
        <link
            rel="preload"
            as="image"
            href="{{ $firstHighlightThumb }}"
            @if ($firstHighlightSrcset !== null)
                imagesrcset="{{ $firstHighlightSrcset }}"
                imagesizes="(min-width: 1024px) 390px, (min-width: 640px) 46vw, 94vw"
            @endif
            fetchpriority="high"
        >
    @endpush
@endif

@section('content')
    {{-- =========================================================================
         EDITORIAL HEADER HALAMAN HIGHLIGHT INSTAGRAM (Breadcrumb, Handle & CTA Profil)
         ========================================================================= --}}
    <section
        data-enter
        aria-labelledby="instagram-page-heading"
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
                        Instagram
                    </li>
                </ol>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6 lg:gap-8">
                <div class="min-w-0 space-y-3">
                    <p
                        data-enter-item
                        class="inline-flex items-center gap-2.5 text-[13px] font-medium text-gold-dark leading-snug"
                    >
                        <span class="w-6 h-px bg-gold shrink-0" aria-hidden="true"></span>
                        <span>{{ $instagram['handle'] }}</span>
                    </p>

                    <h1
                        id="instagram-page-heading"
                        data-enter-item
                        style="--enter-delay: 50ms"
                        class="font-editorial text-[clamp(2rem,3vw+1rem,3.125rem)] leading-[1.12] font-normal text-navy-900 break-words"
                    >
                        {{ $instagram['title'] }}
                    </h1>

                    @if ($instagram['description'] !== '')
                        <p
                            data-enter-item
                            style="--enter-delay: 100ms"
                            class="text-[16px] sm:text-[17px] leading-relaxed text-ink-muted editorial-measure break-words"
                        >
                            {{ $instagram['description'] }}
                        </p>
                    @endif
                </div>

                <div
                    data-enter-item
                    style="--enter-delay: 140ms"
                    class="shrink-0 flex flex-wrap items-center gap-3 self-start lg:self-end"
                >
                    <div data-async-filter-count class="liquid-glass-panel ios-bevel-ring inline-flex items-center gap-3.5 rounded-2xl px-5 py-3">
                        <span class="font-editorial text-[26px] leading-none text-navy-900 tabular-nums">
                            {{ number_format($totalFound, 0, ',', '.') }}
                        </span>
                        <span class="text-[13px] leading-snug text-ink-muted">
                            @if ($filters['has_active'])
                                Unggahan cocok<br>dengan filter
                            @else
                                Unggahan<br>terpublikasi
                            @endif
                        </span>
                    </div>

                    <x-button
                        variant="primary"
                        size="md"
                        :href="$instagram['profile_href']"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                            <circle cx="12" cy="12" r="4"/>
                            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                        </svg>
                        <span>Buka Profil Instagram</span>
                    </x-button>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================================
         FILTER JENIS UNGGAHAN, PENCARIAN CAPTION & GRID SOROTAN INSTAGRAM (FR-04, FR-08)
         ========================================================================= --}}
    <section
        data-async-filter-section
        aria-label="Daftar highlight Instagram terkurasi"
        class="public-band-mist py-10 sm:py-12 lg:py-16"
    >
        <div class="editorial-wrap space-y-8">
            {{-- Panel Pencarian, Urutan & Filter Jenis Konten (iOS 26/27 Liquid Glass) --}}
            <div data-async-filter-panel class="liquid-glass-panel ios-bevel-ring rounded-3xl p-5 sm:p-6 space-y-5">
                <form
                    data-async-filter-form
                    method="GET"
                    action="{{ route('instagram.index') }}"
                    role="search"
                    aria-label="Pencarian highlight Instagram"
                    class="relative z-10 grid grid-cols-1 md:grid-cols-12 gap-3 items-end"
                >
                    @if ($filters['tipe'] !== '')
                        <input type="hidden" name="tipe" value="{{ $filters['tipe'] }}">
                    @endif

                    <div class="md:col-span-6 lg:col-span-7">
                        <label for="instagram-search" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                            Cari Keterangan (Caption) Unggahan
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
                                id="instagram-search"
                                name="q"
                                type="search"
                                value="{{ $filters['q'] }}"
                                maxlength="100"
                                placeholder="Contoh: pembinaan, karya batik, informasi kunjungan..."
                                class="liquid-glass-field pl-10 pr-3.5 py-2.5 text-[15px] placeholder:text-ink-muted/70"
                            >
                        </div>
                    </div>

                    <div class="md:col-span-3 lg:col-span-2">
                        <label for="instagram-sort" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                            Urutkan
                        </label>
                        <select
                            id="instagram-sort"
                            name="urut"
                            data-async-filter-sort
                            class="liquid-glass-field px-3.5 py-2.5 pr-10 text-[15px]"
                        >
                            <option value="kurasi" @selected($filters['urut'] === 'kurasi')>Urutan Kurasi</option>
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
                                    :href="route('instagram.index')"
                                    title="Hapus semua filter aktif"
                                    data-async-filter
                                >
                                    Reset
                                </x-button>
                            @endif
                        </span>
                    </div>
                </form>

                {{-- Pil Filter Jenis Konten Ramah Mobile (iOS 26/27 Liquid Glass Pills) --}}
                <div data-async-filter-pills class="relative z-10 pt-4 border-t border-navy-900/10">
                    <nav aria-label="Filter jenis unggahan Instagram">
                        <div class="editorial-pill-scroll overflow-x-auto pb-1 -mx-1 px-1">
                            <ul class="flex items-center gap-2 min-w-max sm:min-w-0 sm:flex-wrap">
                                <li>
                                    <a
                                        href="{{ $buildTypeUrl(null) }}"
                                        data-async-filter
                                        @if ($isAllActive) aria-current="page" @endif
                                        class="inline-flex items-center gap-2 min-h-[40px] px-4 py-1.5 rounded-full text-[14px] font-medium whitespace-nowrap transition-[background-color,color,box-shadow] duration-200 {{ $isAllActive ? 'liquid-glass-pill-active text-white' : 'liquid-glass-pill-idle text-ink-700 hover:text-navy-900' }}"
                                    >
                                        <span>Semua</span>
                                        <span
                                            class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums {{ $isAllActive ? 'bg-white/20 text-white' : 'bg-navy-900/[0.06] text-ink-muted' }}"
                                        >
                                            {{ $instagram['total_published'] }}
                                        </span>
                                    </a>
                                </li>

                                @foreach ($typeFilters as $typeItem)
                                    @php
                                        $isActive = $activeType !== null && $activeType->value === $typeItem['value'];
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ $buildTypeUrl($typeItem['value']) }}"
                                            data-async-filter
                                            @if ($isActive) aria-current="page" @endif
                                            class="inline-flex items-center gap-2 min-h-[40px] px-4 py-1.5 rounded-full text-[14px] font-medium whitespace-nowrap transition-[background-color,color,box-shadow] duration-200 {{ $isActive ? 'liquid-glass-pill-active text-white' : 'liquid-glass-pill-idle text-ink-700 hover:text-navy-900' }}"
                                        >
                                            <span>{{ $typeItem['label'] }}</span>
                                            <span
                                                class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-navy-900/[0.06] text-ink-muted' }}"
                                            >
                                                {{ $typeItem['count'] }}
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </nav>
                </div>
            </div>

            <div data-async-filter-results class="space-y-8">
            {{-- Ringkasan Filter Aktif --}}
            @if ($filters['has_active'] && $highlights->isNotEmpty())
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[14px] text-ink-muted">
                    <p>
                        Menampilkan
                        <strong class="font-medium text-navy-900 tabular-nums">{{ number_format($totalFound, 0, ',', '.') }}</strong>
                        unggahan
                        @if ($activeType !== null)
                            bertipe <strong class="font-medium text-navy-900">{{ $activeType->label() }}</strong>
                        @endif
                        @if ($filters['q'] !== '')
                            untuk kata kunci <strong class="font-medium text-navy-900">&ldquo;{{ $filters['q'] }}&rdquo;</strong>
                        @endif
                        ({{ $sortLabels[$filters['urut']] ?? 'urutan kurasi' }}).
                    </p>

                    <a
                        href="{{ route('instagram.index') }}"
                        data-async-filter
                        class="editorial-link self-start sm:self-auto text-[14px] font-medium text-navy-900 hover:text-navy-700"
                    >
                        Reset semua filter
                    </a>
                </div>
            @endif

            {{-- Grid Kartu Highlight Instagram & Modal Pratinjau On-Demand --}}
            @if ($highlights->isNotEmpty())
                <div
                    x-data="editorialInstagramShowcase(@js([
                        'handle' => $instagram['handle'],
                        'highlights' => $instagram['highlights_json'],
                    ]))"
                    @editorial-instagram-modal-close.window="closeModal()"
                    @keydown.window="handleModalKeydown($event)"
                    class="space-y-8"
                >
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7">
                        @foreach ($highlights as $highlight)
                            <div data-reveal-item data-reveal-stagger class="flex">
                                <x-public.instagram-card
                                    :highlight="$highlight"
                                    :handle="$instagram['handle']"
                                    :priority="$loop->first"
                                    class="w-full"
                                />
                            </div>
                        @endforeach
                    </div>

                    <x-public.instagram-preview-modal :handle="$instagram['handle']" />

                    <div data-reveal-item>
                        {{ $highlights->links('components.editorial-pagination', [
                            'itemLabel' => 'unggahan',
                            'ariaLabel' => 'Navigasi halaman highlight Instagram',
                        ]) }}
                    </div>
                </div>
            @else
                <div data-reveal-item class="liquid-glass-empty ios-bevel-ring rounded-3xl">
                @if ($highlights->total() > 0 && $highlights->currentPage() > $highlights->lastPage())
                    <x-empty-state
                        icon="search"
                        title="Halaman tidak ditemukan"
                        :description="'Halaman ' . $highlights->currentPage() . ' melebihi total halaman yang tersedia (' . $highlights->lastPage() . ' halaman untuk ' . $highlights->total() . ' unggahan).'"
                    >
                        <x-button variant="primary" :href="$highlights->url($highlights->lastPage())">
                            Kembali ke Halaman Terakhir
                        </x-button>
                    </x-empty-state>
                @elseif ($filters['has_active'])
                    @php
                        $emptyParts = [];
                        if ($filters['is_unknown_type']) {
                            $emptyParts[] = 'jenis unggahan yang dipilih tidak ditemukan';
                        } elseif ($activeType !== null) {
                            $emptyParts[] = 'jenis unggahan "' . $activeType->label() . '"';
                        }
                        if ($filters['q'] !== '') {
                            $emptyParts[] = 'kata kunci "' . $filters['q'] . '"';
                        }
                        $emptyDescription = $emptyParts !== []
                            ? 'Tidak ada sorotan Instagram terpublikasi yang sesuai dengan ' . implode(' dan ', $emptyParts) . '.'
                            : 'Tidak ada sorotan Instagram yang sesuai dengan filter saat ini.';
                    @endphp
                    <x-empty-state
                        icon="search"
                        title="Unggahan tidak ditemukan"
                        :description="$emptyDescription"
                    >
                        <x-button variant="primary" :href="route('instagram.index')" data-async-filter>
                            Reset Filter
                        </x-button>
                    </x-empty-state>
                @else
                    <x-empty-state
                        icon="instagram"
                        title="Belum ada sorotan Instagram terpublikasi"
                        description="Kunjungi kanal resmi Instagram kami untuk mengikuti pembaruan kegiatan pembinaan dan informasi publik terbaru."
                    >
                        <x-button
                            variant="primary"
                            :href="$instagram['profile_href']"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Buka Profil Instagram
                        </x-button>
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
