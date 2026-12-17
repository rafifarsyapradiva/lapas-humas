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
    @vite(['resources/js/public-landing.js'])
@endpush

@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $heroImages = $hero['images'];
    $heroImageCount = count($heroImages);

    $albumTabs = array_merge(['all'], $gallery['categories']->pluck('slug')->all());
    $albumCategoryMap = [];
    foreach ($gallery['categories'] as $cat) {
        $albumCategoryMap[$cat->slug] = [
            'name' => $cat->name,
            'count' => (int) $cat->published_albums_count,
        ];
    }

    $videoFilterTabs = array_merge(
        ['all'],
        array_column($video['categories'], 'label')
    );

    $resolveAlbumUrl = static function (string $slug): string {
        return Route::has('gallery.show')
            ? route('gallery.show', ['slug' => $slug])
            : url('/galeri/'.rawurlencode($slug));
    };
@endphp

@section('content')
    {{-- =========================================================================
         SECTION 2: HERO SECTION (#beranda — FR-01)
         ========================================================================= --}}
    <section
        id="beranda"
        data-enter
        aria-labelledby="hero-heading"
        class="bg-warm-paper"
    >
        <div class="editorial-wrap py-10 sm:py-14 lg:py-16 xl:py-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 sm:gap-10 lg:gap-12 items-center">
                {{-- Kolom Teks Hero (selalu tampil pertama pada perangkat seluler) --}}
                <div class="lg:col-span-6 space-y-5 sm:space-y-6">
                    @if ($hero['tagline'] !== '')
                        <p
                            data-enter-item
                            class="inline-flex items-center gap-2.5 text-[13px] font-medium text-gold-dark leading-snug"
                        >
                            <span class="w-6 h-px bg-gold shrink-0" aria-hidden="true"></span>
                            <span>{{ $hero['tagline'] }}</span>
                        </p>
                    @endif

                    <h1
                        id="hero-heading"
                        data-enter-item
                        style="--enter-delay: 50ms"
                        class="font-editorial text-[clamp(2.125rem,3.4vw+1rem,3.5rem)] leading-[1.1] font-normal text-navy-900"
                    >
                        {{ $hero['title'] }}
                    </h1>

                    @if ($hero['subtitle'] !== '')
                        <p
                            data-enter-item
                            style="--enter-delay: 110ms"
                            class="text-[17px] sm:text-[18px] leading-[1.65] text-ink-700 editorial-measure"
                        >
                            {{ $hero['subtitle'] }}
                        </p>
                    @endif

                    <div
                        data-enter-item
                        style="--enter-delay: 170ms"
                        class="pt-1 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3"
                    >
                        <x-button variant="primary" size="lg" href="#foto-acara" class="w-full sm:w-auto">
                            <span>{{ $hero['cta_primary_label'] }}</span>
                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </x-button>

                        <x-button variant="outline" size="lg" href="#video" class="w-full sm:w-auto">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <polygon points="6 4 20 12 6 20 6 4" stroke-linejoin="round"/>
                            </svg>
                            <span>{{ $hero['cta_secondary_label'] }}</span>
                        </x-button>
                    </div>
                </div>

                {{-- Kolom Visual / Kolase Editorial Hero (tanpa loading="lazy", fetchpriority="high" untuk LCP) --}}
                <div class="lg:col-span-6" data-enter-media>
                    @if ($heroImageCount >= 3)
                        <div class="grid grid-cols-12 gap-3 sm:gap-4">
                            <div class="col-span-12 aspect-[16/10] rounded-lg overflow-hidden border border-hairline bg-warm-stone">
                                <img
                                    src="{{ $heroImages[0]['url'] }}"
                                    alt="{{ $heroImages[0]['alt'] }}"
                                    width="1600"
                                    height="1000"
                                    fetchpriority="high"
                                    decoding="sync"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                            <div class="col-span-6 aspect-[4/3] rounded-lg overflow-hidden border border-hairline bg-warm-stone">
                                <img
                                    src="{{ $heroImages[1]['url'] }}"
                                    alt="{{ $heroImages[1]['alt'] }}"
                                    width="800"
                                    height="600"
                                    decoding="async"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                            <div class="col-span-6 aspect-[4/3] rounded-lg overflow-hidden border border-hairline bg-warm-stone">
                                <img
                                    src="{{ $heroImages[2]['url'] }}"
                                    alt="{{ $heroImages[2]['alt'] }}"
                                    width="800"
                                    height="600"
                                    decoding="async"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                        </div>
                    @elseif ($heroImageCount === 2)
                        <div class="grid grid-cols-12 gap-3 sm:gap-4">
                            <div class="col-span-12 aspect-[16/10] rounded-lg overflow-hidden border border-hairline bg-warm-stone">
                                <img
                                    src="{{ $heroImages[0]['url'] }}"
                                    alt="{{ $heroImages[0]['alt'] }}"
                                    width="1600"
                                    height="1000"
                                    fetchpriority="high"
                                    decoding="sync"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                            <div class="col-span-12 aspect-[16/7] rounded-lg overflow-hidden border border-hairline bg-warm-stone">
                                <img
                                    src="{{ $heroImages[1]['url'] }}"
                                    alt="{{ $heroImages[1]['alt'] }}"
                                    width="1200"
                                    height="525"
                                    decoding="async"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                        </div>
                    @elseif ($heroImageCount === 1)
                        <div class="aspect-[4/3] sm:aspect-[16/11] rounded-lg overflow-hidden border border-hairline bg-warm-stone">
                            <img
                                src="{{ $heroImages[0]['url'] }}"
                                alt="{{ $heroImages[0]['alt'] }}"
                                width="1600"
                                height="1100"
                                fetchpriority="high"
                                decoding="sync"
                                class="h-full w-full object-cover"
                            >
                        </div>
                    @else
                        {{-- Fallback Visual Institusional Elegan saat belum ada gambar Hero maupun Album Publik --}}
                        <div
                            data-surface="dark"
                            class="aspect-[4/3] sm:aspect-[16/11] rounded-lg bg-navy-900 border border-navy-800 p-5 sm:p-7"
                        >
                            <div class="h-full w-full rounded-md border border-gold/30 p-6 sm:p-8 flex flex-col justify-between">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-md bg-navy-950 border border-white/15" aria-hidden="true">
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                            <rect x="3.75" y="5.75" width="16.5" height="12.5" rx="2" stroke="#C6A15B"/>
                                            <circle cx="12" cy="12" r="2.75" stroke="#FFFFFF"/>
                                            <path d="M8.5 5.75L9.75 4H14.25L15.5 5.75" stroke="#C6A15B" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </span>
                                    <span class="text-[13px] font-medium text-gold-light">
                                        {{ $instagram['handle'] }}
                                    </span>
                                </div>

                                <div class="space-y-3">
                                    <div class="w-10 h-px bg-gold-light/80" aria-hidden="true"></div>
                                    <p class="font-editorial text-[24px] sm:text-[28px] leading-[1.2] text-white">
                                        {{ $settings['site_name'] }}
                                    </p>
                                    @if ($hero['tagline'] !== '')
                                        <p class="text-[14px] sm:text-[15px] text-white/75 leading-relaxed max-w-md">
                                            {{ $hero['tagline'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================================
         SECTION 3: PITA RINGKASAN STATISTIK (DINAMIS: AUTO / MANUAL)
         ========================================================================= --}}
    <section
        aria-label="Ringkasan statistik dokumentasi"
        data-surface="dark"
        class="bg-navy-900 text-white border-y border-white/10"
    >
        <div class="editorial-wrap py-6 sm:py-8">
            <dl class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
                @foreach ($stats['items'] as $index => $stat)
                    @php
                        $colPadding = match ($index) {
                            0 => 'py-4 sm:py-1 sm:pr-8',
                            1 => 'py-4 sm:py-1 sm:px-8',
                            default => 'py-4 sm:py-1 sm:pl-8',
                        };
                    @endphp
                    <div class="{{ $colPadding }}">
                        <dd class="font-editorial text-[clamp(2rem,2.2vw+1rem,2.75rem)] leading-none font-normal text-white tabular-nums">
                            {{ $stat['formatted'] }}
                        </dd>
                        <dt class="mt-2.5 flex items-center gap-2.5 text-[14px] sm:text-[15px] text-white/80 font-normal">
                            <span class="w-4 h-px bg-gold-light shrink-0" aria-hidden="true"></span>
                            <span>{{ $stat['label'] }}</span>
                        </dt>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- =========================================================================
         SECTION 4: DOKUMENTASI FOTO ACARA (#foto-acara — FR-02)
         ========================================================================= --}}
    <section
        id="foto-acara"
        aria-labelledby="heading-foto-acara"
        class="bg-warm-paper py-16 sm:py-20 lg:py-24"
    >
        <div class="editorial-wrap">
            <x-section-header
                :title="$gallery['title']"
                :description="$gallery['subtitle']"
                heading-id="heading-foto-acara"
            >
                <x-slot:actions>
                    <x-button variant="outline" :href="$gallery['archive_href']">
                        <span>Lihat Semua Arsip Foto</span>
                        <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                        </svg>
                    </x-button>
                </x-slot:actions>
            </x-section-header>

            @if ($gallery['total_published'] > 0 && $gallery['albums']->isNotEmpty())
                <div
                    class="mt-8 sm:mt-10"
                    x-data="editorialAlbumShowcase(@js([
                        'tabs' => $albumTabs,
                        'categories' => $albumCategoryMap,
                        'initialItems' => $gallery['initial_items_json'],
                        'totalPublished' => $gallery['total_published'],
                        'endpoint' => $gallery['filter_endpoint'],
                        'archiveBaseUrl' => $gallery['archive_href'],
                    ]))"
                >
                    {{-- Bar Filter Kategori Dinamis (WAI-ARIA Tablist) --}}
                    @if ($gallery['categories']->isNotEmpty())
                        <div class="editorial-pill-scroll overflow-x-auto pb-1 -mx-1 px-1">
                            <div
                                role="tablist"
                                aria-label="Filter kategori dokumentasi foto"
                                aria-orientation="horizontal"
                                class="flex items-center gap-2 min-w-max sm:min-w-0 sm:flex-wrap"
                            >
                                <button
                                    type="button"
                                    id="album-tab-all"
                                    x-ref="albumTab_all"
                                    role="tab"
                                    aria-controls="album-grid-panel"
                                    :aria-selected="(activeCategory === 'all').toString()"
                                    :tabindex="activeCategory === 'all' ? 0 : -1"
                                    @click="selectCategory('all')"
                                    @keydown="handleTabKeydown($event, 0)"
                                    :class="activeCategory === 'all'
                                        ? 'bg-navy text-white border-navy'
                                        : 'bg-surface text-ink-700 border-hairline hover:border-border-strong hover:text-navy-900'"
                                    class="btn-editorial inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-md border text-[14px] font-medium whitespace-nowrap cursor-pointer bg-navy text-white border-navy"
                                >
                                    <span>Semua</span>
                                    <span
                                        :class="activeCategory === 'all' ? 'bg-white/15 text-white' : 'bg-warm-stone text-ink-muted'"
                                        class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums bg-white/15 text-white"
                                    >
                                        {{ $gallery['total_published'] }}
                                    </span>
                                </button>

                                @foreach ($gallery['categories'] as $catIndex => $category)
                                    <button
                                        type="button"
                                        id="album-tab-{{ $category->slug }}"
                                        x-ref="albumTab_{{ $category->slug }}"
                                        role="tab"
                                        aria-controls="album-grid-panel"
                                        :aria-selected="(activeCategory === '{{ $category->slug }}').toString()"
                                        :tabindex="activeCategory === '{{ $category->slug }}' ? 0 : -1"
                                        @click="selectCategory('{{ $category->slug }}')"
                                        @keydown="handleTabKeydown($event, {{ $catIndex + 1 }})"
                                        :class="activeCategory === '{{ $category->slug }}'
                                            ? 'bg-navy text-white border-navy'
                                            : 'bg-surface text-ink-700 border-hairline hover:border-border-strong hover:text-navy-900'"
                                        class="btn-editorial inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-md border text-[14px] font-medium whitespace-nowrap cursor-pointer bg-surface text-ink-700 border-hairline"
                                    >
                                        <span>{{ $category->name }}</span>
                                        <span
                                            :class="activeCategory === '{{ $category->slug }}' ? 'bg-white/15 text-white' : 'bg-warm-stone text-ink-muted'"
                                            class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums bg-warm-stone text-ink-muted"
                                        >
                                            {{ (int) $category->published_albums_count }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <p class="sr-only" aria-live="polite" x-text="statusMessage"></p>

                    <div id="album-grid-panel" role="tabpanel" class="mt-6 sm:mt-8">
                        {{-- Grid SSR Default (Tab "Semua") --}}
                        <div
                            x-show="activeCategory === 'all'"
                            class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7"
                        >
                            @foreach ($gallery['albums'] as $album)
                                @php
                                    $albumHref = $resolveAlbumUrl($album->slug);
                                    $coverUrl = $album->cover_url;
                                @endphp
                                <article class="editorial-card group relative flex flex-col rounded-lg border border-hairline bg-surface overflow-hidden">
                                    <div class="aspect-editorial-card editorial-zoom bg-warm-stone relative">
                                        @if ($coverUrl !== null)
                                            <img
                                                src="{{ $coverUrl }}"
                                                alt="{{ $album->title }}"
                                                width="720"
                                                height="540"
                                                loading="lazy"
                                                decoding="async"
                                                class="h-full w-full object-cover"
                                            >
                                        @else
                                            <div class="h-full w-full flex items-center justify-center bg-navy-50 text-navy-700/60" aria-hidden="true">
                                                <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                    <circle cx="8.5" cy="10" r="1.5"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                                </svg>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="p-5 flex-1 flex flex-col">
                                        <div class="flex items-center justify-between gap-2 text-[13px]">
                                            <span class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-0.5 font-medium text-navy-800 truncate">
                                                {{ $album->category?->name ?? 'Dokumentasi' }}
                                            </span>
                                            <span class="inline-flex items-center gap-1.5 text-ink-muted tabular-nums whitespace-nowrap shrink-0">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                    <circle cx="8.5" cy="10" r="1.5"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                                </svg>
                                                <span>{{ (int) $album->photos_count }} foto</span>
                                            </span>
                                        </div>

                                        <h3 class="mt-3 mb-4 font-editorial text-[21px] leading-[1.3] font-normal text-navy-900 group-hover:text-navy-700 transition-colors duration-150">
                                            <a
                                                href="{{ $albumHref }}"
                                                class="after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-navy focus-visible:after:ring-inset"
                                            >
                                                {{ $album->title }}
                                            </a>
                                        </h3>

                                        <div class="mt-auto pt-4 border-t border-hairline/70 flex items-center justify-between gap-3 text-[14px]">
                                            <time
                                                datetime="{{ $album->event_date?->format('Y-m-d') }}"
                                                class="text-ink-muted"
                                            >
                                                {{ $album->formatted_event_date }}
                                            </time>
                                            <span class="inline-flex items-center gap-1 font-medium text-navy-900 whitespace-nowrap" aria-hidden="true">
                                                <span>Buka Album</span>
                                                <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                                </svg>
                                            </span>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        {{-- Grid Dinamis Hasil Filter Kategori (Alpine.js, bebas x-html) --}}
                        <div x-show="activeCategory !== 'all'" x-cloak>
                            {{-- Skeleton Loading --}}
                            <div
                                x-show="loading"
                                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7"
                                aria-busy="true"
                            >
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="rounded-lg border border-hairline bg-surface overflow-hidden animate-pulse">
                                        <div class="aspect-editorial-card bg-warm-stone"></div>
                                        <div class="p-5 space-y-3">
                                            <div class="h-4 w-24 rounded bg-warm-stone"></div>
                                            <div class="h-6 w-11/12 rounded bg-warm-stone"></div>
                                            <div class="h-4 w-1/2 rounded bg-warm-stone"></div>
                                        </div>
                                    </div>
                                @endfor
                            </div>

                            {{-- State Error Jaringan --}}
                            <div
                                x-show="!loading && error !== ''"
                                role="alert"
                                class="rounded-lg border border-danger-border bg-danger-soft px-6 py-8 text-center"
                            >
                                <p class="text-[15px] font-medium text-danger" x-text="error"></p>
                                <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                                    <button
                                        type="button"
                                        @click="retryCategory()"
                                        class="btn-editorial inline-flex items-center justify-center min-h-[44px] px-5 py-2 rounded-md border border-navy bg-navy text-white text-[14px] font-medium cursor-pointer"
                                    >
                                        Coba Lagi
                                    </button>
                                    <a
                                        :href="archiveUrl"
                                        class="btn-editorial inline-flex items-center justify-center min-h-[44px] px-5 py-2 rounded-md border border-navy/35 bg-surface text-navy-900 text-[14px] font-medium"
                                    >
                                        Buka Arsip Kategori
                                    </a>
                                </div>
                            </div>

                            {{-- Empty State Kategori Tanpa Album Publik --}}
                            <div
                                x-show="!loading && error === '' && items.length === 0"
                                class="rounded-lg border border-dashed border-border-strong bg-surface px-6 py-12 text-center"
                            >
                                <h3 class="font-editorial text-xl font-medium text-navy-900">
                                    Belum ada dokumentasi pada kategori <span x-text="activeCategoryName"></span>
                                </h3>
                                <p class="mt-2 mx-auto max-w-md text-[15px] text-ink-muted leading-relaxed">
                                    Pilih kategori lain atau lihat seluruh arsip dokumentasi foto kegiatan yang telah dipublikasikan.
                                </p>
                                <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                                    <button
                                        type="button"
                                        @click="selectCategory('all', true)"
                                        class="btn-editorial inline-flex items-center justify-center min-h-[44px] px-5 py-2 rounded-md border border-navy bg-navy text-white text-[14px] font-medium cursor-pointer"
                                    >
                                        Tampilkan Semua Kategori
                                    </button>
                                </div>
                            </div>

                            {{-- Kartu Album Terfilter --}}
                            <div
                                x-show="!loading && error === '' && items.length > 0"
                                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7"
                            >
                                <template x-for="album in items" :key="album.id">
                                    <article class="editorial-card group relative flex flex-col rounded-lg border border-hairline bg-surface overflow-hidden">
                                        <div class="aspect-editorial-card editorial-zoom bg-warm-stone relative">
                                            <template x-if="album.cover_url">
                                                <img
                                                    :src="album.cover_url"
                                                    :alt="album.title"
                                                    width="720"
                                                    height="540"
                                                    loading="lazy"
                                                    decoding="async"
                                                    class="h-full w-full object-cover"
                                                >
                                            </template>
                                            <template x-if="!album.cover_url">
                                                <div class="h-full w-full flex items-center justify-center bg-navy-50 text-navy-700/60" aria-hidden="true">
                                                    <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                        <circle cx="8.5" cy="10" r="1.5"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                                    </svg>
                                                </div>
                                            </template>
                                        </div>

                                        <div class="p-5 flex-1 flex flex-col">
                                            <div class="flex items-center justify-between gap-2 text-[13px]">
                                                <span
                                                    class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-0.5 font-medium text-navy-800 truncate"
                                                    x-text="album.category_name"
                                                ></span>
                                                <span class="inline-flex items-center gap-1.5 text-ink-muted tabular-nums whitespace-nowrap shrink-0">
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                        <circle cx="8.5" cy="10" r="1.5"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                                    </svg>
                                                    <span x-text="`${album.photos_count} foto`"></span>
                                                </span>
                                            </div>

                                            <h3 class="mt-3 mb-4 font-editorial text-[21px] leading-[1.3] font-normal text-navy-900 group-hover:text-navy-700 transition-colors duration-150">
                                                <a
                                                    :href="album.url"
                                                    class="after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-navy focus-visible:after:ring-inset"
                                                    x-text="album.title"
                                                ></a>
                                            </h3>

                                            <div class="mt-auto pt-4 border-t border-hairline/70 flex items-center justify-between gap-3 text-[14px]">
                                                <time
                                                    :datetime="album.event_date_iso"
                                                    class="text-ink-muted"
                                                    x-text="album.formatted_event_date"
                                                ></time>
                                                <span class="inline-flex items-center gap-1 font-medium text-navy-900 whitespace-nowrap" aria-hidden="true">
                                                    <span>Buka Album</span>
                                                    <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                                    </svg>
                                                </span>
                                            </div>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Tautan Arsip Bawah (kontekstual saat kategori aktif atau layar kecil) --}}
                    <div class="mt-8 pt-6 border-t border-hairline flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <p class="text-[14px] text-ink-muted">
                            <span x-show="activeCategory === 'all'">
                                Menampilkan {{ $gallery['albums']->count() }} dari {{ $gallery['total_published'] }} album kegiatan terpublikasi.
                            </span>
                            <span x-show="activeCategory !== 'all'" x-cloak>
                                Kategori <strong class="font-medium text-navy-900" x-text="activeCategoryName"></strong>
                                (<span class="tabular-nums" x-text="totalInCategory"></span> album terpublikasi).
                            </span>
                        </p>

                        <a
                            :href="archiveUrl"
                            href="{{ $gallery['archive_href'] }}"
                            class="btn-editorial inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-md border border-navy/35 bg-surface text-navy-900 text-[15px] font-medium hover:bg-navy-50 hover:border-navy w-full sm:w-auto"
                        >
                            <span>Lihat Semua Arsip Foto</span>
                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </a>
                    </div>
                </div>
            @else
                <div class="mt-8">
                    <x-empty-state
                        icon="photo"
                        title="Belum ada album foto terpublikasi"
                        description="Dokumentasi foto kegiatan yang telah lolos kurasi dan izin publikasi akan tampil di sini."
                    />
                </div>
            @endif
        </div>
    </section>

    {{-- =========================================================================
         SECTION 5: HIGHLIGHT INSTAGRAM (#instagram — FR-04)
         ========================================================================= --}}
    <section
        id="instagram"
        aria-labelledby="heading-instagram"
        class="bg-surface border-t border-hairline py-16 sm:py-20 lg:py-24"
    >
        <div class="editorial-wrap">
            <x-section-header
                :eyebrow="$instagram['handle']"
                :title="$instagram['title']"
                :description="$instagram['description']"
                heading-id="heading-instagram"
            >
                <x-slot:actions>
                    <x-button
                        variant="primary"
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
                </x-slot:actions>
            </x-section-header>

            @if ($instagram['highlights']->isNotEmpty())
                <div
                    x-data="editorialInstagramShowcase(@js([
                        'handle' => $instagram['handle'],
                        'highlights' => $instagram['highlights_json'],
                    ]))"
                    @keydown.window="handleModalKeydown($event)"
                    class="mt-8 sm:mt-10"
                >
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7">
                        @foreach ($instagram['highlights'] as $highlight)
                            @php
                                $highlightHref = Route::has('go.instagram.highlight')
                                    ? route('go.instagram.highlight', ['highlight' => $highlight->id])
                                    : $highlight->post_url;
                                $trimmedCaption = trim((string) ($highlight->caption ?? ''));
                                $igAltText = $trimmedCaption !== ''
                                    ? Str::limit($trimmedCaption, 110)
                                    : sprintf('Unggahan %s %s', $highlight->post_type_label, $instagram['handle']);
                            @endphp
                            <article class="editorial-card group flex flex-col rounded-lg border border-hairline bg-surface overflow-hidden">
                                <button
                                    type="button"
                                    @click="openById({{ $highlight->id }}, $event.currentTarget)"
                                    aria-label="Pratinjau unggahan {{ $highlight->post_type_label }} {{ $instagram['handle'] }}{{ $trimmedCaption !== '' ? ': ' . Str::limit($trimmedCaption, 70) : '' }}"
                                    class="aspect-instagram editorial-zoom bg-warm-stone relative block w-full text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy focus-visible:ring-inset"
                                >
                                    @if ($highlight->thumbnail_url !== null)
                                        <img
                                            src="{{ $highlight->thumbnail_url }}"
                                            alt="{{ $igAltText }}"
                                            width="720"
                                            height="900"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-full w-full object-cover"
                                        >
                                    @else
                                        <span class="h-full w-full flex items-center justify-center bg-navy-50 text-navy-700/60" aria-hidden="true">
                                            <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                                <circle cx="12" cy="12" r="4"/>
                                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                            </svg>
                                        </span>
                                    @endif

                                    <span
                                        aria-hidden="true"
                                        class="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-md bg-navy-950/80 px-2.5 py-1.5 text-[12px] font-medium text-white border border-white/15 opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-150"
                                    >
                                        <svg class="h-3.5 w-3.5 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <span>Pratinjau</span>
                                    </span>
                                </button>

                                <div class="p-5 flex-1 flex flex-col">
                                    <div class="flex items-center justify-between gap-2">
                                        <x-status-badge :status="$highlight->post_type" size="sm" />

                                        @if ($highlight->formatted_posted_at !== null)
                                            <time
                                                datetime="{{ $highlight->posted_at?->format('Y-m-d') }}"
                                                class="text-[13px] text-ink-muted whitespace-nowrap"
                                            >
                                                {{ $highlight->formatted_posted_at }}
                                            </time>
                                        @endif
                                    </div>

                                    @if ($trimmedCaption !== '')
                                        <p class="mt-3 mb-4 text-[15px] leading-relaxed text-ink-700 line-clamp-2">
                                            {{ $trimmedCaption }}
                                        </p>
                                    @endif

                                    <div class="mt-auto pt-3 border-t border-hairline/70 flex items-center justify-between gap-2">
                                        <button
                                            type="button"
                                            @click="openById({{ $highlight->id }}, $event.currentTarget)"
                                            class="inline-flex items-center gap-1.5 min-h-[44px] pr-2 text-[14px] font-medium text-ink-700 hover:text-navy-900 whitespace-nowrap cursor-pointer transition-colors duration-150"
                                        >
                                            <svg class="h-4 w-4 shrink-0 text-gold-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                            <span>Pratinjau</span>
                                        </button>

                                        <a
                                            href="{{ $highlightHref }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="editorial-link inline-flex items-center gap-1.5 min-h-[44px] pl-2 text-[14px] font-medium text-navy-900 whitespace-nowrap shrink-0"
                                        >
                                            <span>Lihat di Instagram</span>
                                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Modal Pratinjau & Embed On-Demand Highlight Instagram (FR-08 — WAI-ARIA Dialog, 0 iframe di HTML awal) --}}
                    <div
                        x-show="modalOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        @click.self="closeModal()"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="instagram-modal-title"
                        class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-navy-950/75"
                    >
                        <div
                            x-ref="instagramDialog"
                            class="w-full max-w-4xl max-h-[90svh] flex flex-col rounded-lg border border-hairline bg-surface text-ink-900 shadow-2xl overflow-hidden"
                        >
                            {{-- Modal Header --}}
                            <div class="shrink-0 flex items-center justify-between gap-4 px-5 py-4 border-b border-hairline bg-warm-paper">
                                <div class="min-w-0 flex items-center gap-3">
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-navy text-white border border-navy-800" aria-hidden="true">
                                        <svg class="h-4 w-4 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                                            <circle cx="12" cy="12" r="4"/>
                                            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <h3 id="instagram-modal-title" class="font-editorial text-lg sm:text-xl font-medium text-navy-900 truncate">
                                            {{ $instagram['handle'] }}
                                        </h3>
                                        <p class="flex flex-wrap items-center gap-x-2 text-[13px] text-ink-muted">
                                            <span class="font-medium text-navy-800" x-text="activeItem?.post_type_label || 'Post'"></span>
                                            <span x-show="activeItem?.formatted_posted_at" aria-hidden="true">&middot;</span>
                                            <time
                                                x-show="activeItem?.formatted_posted_at"
                                                :datetime="activeItem?.posted_at_iso || ''"
                                                x-text="activeItem?.formatted_posted_at || ''"
                                            ></time>
                                        </p>
                                    </div>
                                </div>

                                <button
                                    x-ref="closeInstagramModal"
                                    type="button"
                                    @click="closeModal()"
                                    aria-label="Tutup pratinjau unggahan Instagram"
                                    class="btn-editorial shrink-0 inline-flex h-11 w-11 items-center justify-center rounded-md border border-hairline bg-surface text-navy-900 hover:bg-warm-stone hover:border-border-strong cursor-pointer"
                                >
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                                    </svg>
                                </button>
                            </div>

                            {{-- Modal Body (2 Kolom Desktop: Visual/Embed di Kiri + Caption Utuh & Fallback di Kanan) --}}
                            <div class="flex-1 overflow-y-auto grid grid-cols-1 lg:grid-cols-12">
                                {{-- Kolom Kiri: Pratinjau Foto Lokal vs Embed Instagram On-Demand --}}
                                <div class="lg:col-span-6 bg-warm-stone/60 border-b lg:border-b-0 lg:border-r border-hairline p-4 sm:p-5 flex flex-col gap-3">
                                    <div
                                        x-show="activeItem?.embed_iframe_url"
                                        class="inline-flex rounded-md border border-hairline bg-surface p-0.5 self-start"
                                        role="group"
                                        aria-label="Mode tampilan pratinjau Instagram"
                                    >
                                        <button
                                            type="button"
                                            @click="switchMode('preview')"
                                            :aria-pressed="(mode === 'preview').toString()"
                                            :class="mode === 'preview' ? 'bg-navy text-white' : 'text-ink-700 hover:text-navy-900'"
                                            class="min-h-[40px] px-3.5 rounded-[5px] text-[13px] font-medium transition-colors duration-150 cursor-pointer"
                                        >
                                            Pratinjau Lokal
                                        </button>
                                        <button
                                            type="button"
                                            @click="switchMode('embed')"
                                            :aria-pressed="(mode === 'embed').toString()"
                                            :class="mode === 'embed' ? 'bg-navy text-white' : 'text-ink-700 hover:text-navy-900'"
                                            class="min-h-[40px] px-3.5 rounded-[5px] text-[13px] font-medium transition-colors duration-150 cursor-pointer"
                                        >
                                            Muat Embed Instagram
                                        </button>
                                    </div>

                                    {{-- Mode 1: Pratinjau Foto Lokal WebP (Instan & Tidak Pernah Blank) --}}
                                    <div
                                        x-show="mode === 'preview'"
                                        class="aspect-instagram w-full rounded-md overflow-hidden border border-hairline bg-warm-paper"
                                    >
                                        <template x-if="activeItem && activeItem.thumbnail_url">
                                            <img
                                                :src="activeItem.thumbnail_url"
                                                :alt="activeItem.alt"
                                                class="h-full w-full object-cover"
                                            >
                                        </template>
                                    </div>

                                    {{-- Mode 2: Embed Instagram On-Demand + Fallback Jelas --}}
                                    <div
                                        x-show="mode === 'embed'"
                                        x-cloak
                                        class="flex-1 flex flex-col gap-3"
                                    >
                                        <div class="relative min-h-[440px] w-full rounded-md border border-hairline bg-surface overflow-hidden">
                                            <div
                                                x-show="embedLoading"
                                                class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-2.5 bg-surface/95 p-6 text-center text-[14px] text-ink-muted"
                                                role="status"
                                                aria-live="polite"
                                            >
                                                <svg class="h-7 w-7 animate-spin text-navy" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/>
                                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/>
                                                </svg>
                                                <span>Memuat embed resmi dari Instagram...</span>
                                            </div>

                                            <blockquote
                                                class="instagram-media m-0 w-full h-full"
                                                :data-instgrm-permalink="activeItem?.post_url || ''"
                                                data-instgrm-version="14"
                                            >
                                                <div x-ref="instagramEmbedHost" class="w-full h-full min-h-[440px]"></div>
                                            </blockquote>
                                        </div>

                                        <div
                                            :class="embedFailed ? 'border-warning-border bg-warning-soft text-warning' : 'border-hairline bg-surface text-ink-muted'"
                                            class="rounded-md border px-3.5 py-2.5 text-[13px] leading-relaxed"
                                        >
                                            <span x-show="!embedFailed">
                                                Embed pihak ketiga dapat diblokir oleh fitur privasi browser atau ekstensi pemblokir pelacak. Gunakan tombol <strong>Buka Langsung di Instagram</strong> apabila pratinjau tidak muncul.
                                            </span>
                                            <span x-show="embedFailed" x-cloak>
                                                Embed Instagram tidak dapat dimuat di browser ini. Anda tetap dapat melihat unggahan lengkap melalui tombol <strong>Buka Langsung di Instagram</strong> atau kembali ke <strong>Pratinjau Lokal</strong>.
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Kolom Kanan: Caption Lengkap & CTA Fallback Langsung ke Instagram --}}
                                <div class="lg:col-span-6 p-5 sm:p-6 flex flex-col justify-between gap-6 bg-surface">
                                    <div class="space-y-4">
                                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-hairline">
                                            <span class="text-[13px] font-medium text-gold-dark">Keterangan Unggahan</span>
                                            <span class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-0.5 text-[12px] font-medium text-navy-800" x-text="activeItem?.post_type_label || 'Post'"></span>
                                        </div>

                                        <p
                                            x-show="activeItem && activeItem.caption !== ''"
                                            x-text="activeItem?.caption || ''"
                                            class="text-[15px] leading-[1.7] text-ink-700 whitespace-pre-line editorial-measure"
                                        ></p>

                                        <p
                                            x-show="activeItem && activeItem.caption === ''"
                                            class="text-[14px] italic text-ink-muted"
                                        >
                                            Unggahan terkurasi dari kanal resmi {{ $instagram['handle'] }}. Buka tautan di bawah untuk melihat detail unggahan asli di Instagram.
                                        </p>
                                    </div>

                                    <div class="pt-4 border-t border-hairline space-y-3">
                                        <a
                                            :href="activeItem?.track_url || '#'"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[48px] px-5 py-2.5 rounded-md border border-navy bg-navy text-white text-[15px] font-medium hover:bg-navy-800"
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                                <circle cx="12" cy="12" r="4"/>
                                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                            </svg>
                                            <span>Buka Langsung di Instagram</span>
                                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                            </svg>
                                        </a>

                                        <button
                                            x-show="activeItem?.embed_iframe_url && mode === 'preview'"
                                            type="button"
                                            @click="loadEmbed()"
                                            class="btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-md border border-hairline bg-warm-paper text-navy-900 text-[14px] font-medium hover:bg-warm-stone hover:border-border-strong cursor-pointer"
                                        >
                                            <span>Tampilkan Embed Instagram di Modal</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="mt-8">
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
                    </x-empty-state>
                </div>
            @endif
        </div>
    </section>

    {{-- =========================================================================
         SECTION 6: GALERI VIDEO KARYA (#video — FR-05 & Facade Video Player)
         ========================================================================= --}}
    <section
        id="video"
        aria-labelledby="heading-video"
        class="bg-warm-stone border-t border-hairline py-16 sm:py-20 lg:py-24"
    >
        <div class="editorial-wrap">
            <x-section-header
                :title="$video['title']"
                :description="$video['subtitle']"
                heading-id="heading-video"
            />

            @if ($video['featured'] !== null)
                @php
                    /** @var \App\Models\Video $featuredVideo */
                    $featuredVideo = $video['featured'];
                    $featuredAutoplayUrl = $featuredVideo->autoplay_embed_src;
                    $featuredReleaseDate = $featuredVideo->created_at?->translatedFormat('d F Y');
                @endphp

                {{-- 6A. Video Unggulan (Featured Video) dengan Facade Player Inline --}}
                <article
                    x-data="editorialFeaturedVideo(@js([
                        'autoplayEmbedSrc' => $featuredAutoplayUrl,
                        'title' => $featuredVideo->title,
                    ]))"
                    @editorial-stop-featured-video.window="stop()"
                    class="mt-8 sm:mt-10 rounded-lg border border-hairline bg-surface overflow-hidden"
                >
                    <div class="grid grid-cols-1 lg:grid-cols-12">
                        {{-- Stage 16:9 (0 <iframe> di HTML awal; disuntikkan ke playerHost saat klik Play) --}}
                        <div class="lg:col-span-7 xl:col-span-8 bg-navy-950 relative aspect-video-stage lg:aspect-auto lg:min-h-[420px] lg:h-full overflow-hidden">
                            <div
                                x-ref="playerHost"
                                x-show="playing"
                                x-cloak
                                class="absolute inset-0 h-full w-full"
                            ></div>

                            <div x-show="!playing" class="absolute inset-0 h-full w-full">
                                @if ($featuredAutoplayUrl !== null)
                                    <button
                                        type="button"
                                        @click="play()"
                                        aria-label="Putar video unggulan: {{ $featuredVideo->title }}"
                                        class="group/play relative block h-full w-full text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-light focus-visible:ring-inset"
                                    >
                                        @if ($featuredVideo->thumbnail_url !== null)
                                            <img
                                                src="{{ $featuredVideo->thumbnail_url }}"
                                                alt="{{ $featuredVideo->title }}"
                                                width="1280"
                                                height="720"
                                                loading="lazy"
                                                decoding="async"
                                                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover/play:scale-[1.025]"
                                            >
                                        @else
                                            <div class="h-full w-full bg-navy-900" aria-hidden="true"></div>
                                        @endif

                                        <span class="absolute inset-0 bg-navy-950/35 group-hover/play:bg-navy-950/25 transition-colors duration-150" aria-hidden="true"></span>

                                        <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                            <span class="inline-flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-full bg-surface/95 text-navy-900 border border-white/70 shadow-lg transition-transform duration-150 group-hover/play:scale-105">
                                                <svg class="h-7 w-7 sm:h-8 sm:w-8 translate-x-0.5" viewBox="0 0 24 24" fill="currentColor">
                                                    <polygon points="6 4 20 12 6 20 6 4"/>
                                                </svg>
                                            </span>
                                        </span>

                                        @if (is_string($featuredVideo->duration) && trim($featuredVideo->duration) !== '')
                                            <span class="absolute bottom-3 right-3 rounded bg-navy-950/85 px-2.5 py-1 text-[13px] font-medium text-white tabular-nums">
                                                {{ trim($featuredVideo->duration) }}
                                            </span>
                                        @endif
                                    </button>
                                @else
                                    <div class="h-full w-full flex items-center justify-center bg-navy-900 text-white/75 p-6 text-center text-[14px]">
                                        Tautan pemutar video sedang tidak tersedia.
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Panel Sinopsis & Metadata Video Unggulan --}}
                        <div class="lg:col-span-5 xl:col-span-4 p-6 sm:p-8 flex flex-col justify-between bg-surface border-t lg:border-t-0 lg:border-l border-hairline">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge status="featured" size="sm">Video Unggulan</x-status-badge>

                                    @if (is_string($featuredVideo->category_label) && trim($featuredVideo->category_label) !== '')
                                        <span class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-0.5 text-[13px] font-medium text-navy-800">
                                            {{ trim($featuredVideo->category_label) }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="mt-4 font-editorial text-[24px] sm:text-[28px] leading-[1.2] font-normal text-navy-900">
                                    {{ $featuredVideo->title }}
                                </h3>

                                @if (is_string($featuredVideo->synopsis) && trim($featuredVideo->synopsis) !== '')
                                    <p class="mt-3 text-[15px] leading-relaxed text-ink-700">
                                        {{ trim($featuredVideo->synopsis) }}
                                    </p>
                                @endif
                            </div>

                            <div class="mt-6 pt-5 border-t border-hairline space-y-5">
                                <dl class="grid grid-cols-1 gap-2.5 text-[14px]">
                                    @if (is_string($featuredVideo->creator_role) && trim($featuredVideo->creator_role) !== '')
                                        <div class="flex items-start justify-between gap-4">
                                            <dt class="text-ink-muted shrink-0">Peran Kreator</dt>
                                            <dd class="font-medium text-ink-900 text-right">{{ trim($featuredVideo->creator_role) }}</dd>
                                        </div>
                                    @endif

                                    @if (is_string($featuredVideo->duration) && trim($featuredVideo->duration) !== '')
                                        <div class="flex items-start justify-between gap-4">
                                            <dt class="text-ink-muted shrink-0">Durasi</dt>
                                            <dd class="font-medium text-ink-900 tabular-nums text-right">{{ trim($featuredVideo->duration) }}</dd>
                                        </div>
                                    @endif

                                    @if ($featuredReleaseDate !== null)
                                        <div class="flex items-start justify-between gap-4">
                                            <dt class="text-ink-muted shrink-0">Tanggal Rilis</dt>
                                            <dd class="font-medium text-ink-900 text-right">
                                                <time datetime="{{ $featuredVideo->created_at?->format('Y-m-d') }}">
                                                    {{ $featuredReleaseDate }}
                                                </time>
                                            </dd>
                                        </div>
                                    @endif

                                    @if ($featuredVideo->provider_label !== null)
                                        <div class="flex items-start justify-between gap-4">
                                            <dt class="text-ink-muted shrink-0">Platform</dt>
                                            <dd class="font-medium text-ink-900 text-right">{{ $featuredVideo->provider_label }}</dd>
                                        </div>
                                    @endif
                                </dl>

                                @if ($featuredAutoplayUrl !== null)
                                    <div class="flex items-center gap-3">
                                        <button
                                            type="button"
                                            x-show="!playing"
                                            @click="play()"
                                            class="btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-md border border-navy bg-navy text-white text-[15px] font-medium hover:bg-navy-800 cursor-pointer"
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <polygon points="6 4 20 12 6 20 6 4"/>
                                            </svg>
                                            <span>Putar Video</span>
                                        </button>

                                        <button
                                            type="button"
                                            x-show="playing"
                                            x-cloak
                                            @click="stop()"
                                            class="btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-md border border-hairline bg-warm-stone text-ink-900 text-[15px] font-medium hover:border-border-strong cursor-pointer"
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <rect x="6" y="6" width="12" height="12" rx="1"/>
                                            </svg>
                                            <span>Hentikan Pemutaran</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>

                {{-- 6B. Filter Jenis Video & Grid Video Lainnya + Modal Pemutar Aksesibel --}}
                @if ($video['others']->isNotEmpty())
                    <div
                        class="mt-12 sm:mt-14"
                        x-data="editorialVideoGallery(@js([
                            'categories' => $videoFilterTabs,
                            'videos' => $video['other_videos_json'],
                        ]))"
                        @editorial-video-modal-close.window="closeModal()"
                        @keydown.window="handleModalKeydown($event)"
                    >
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                            <h3 class="font-editorial text-[22px] sm:text-[26px] leading-[1.2] font-normal text-navy-900">
                                Video Lainnya
                            </h3>

                            @if (count($video['categories']) > 0)
                                <div class="editorial-pill-scroll overflow-x-auto pb-1 -mx-1 px-1">
                                    <div
                                        role="tablist"
                                        aria-label="Filter jenis video"
                                        aria-orientation="horizontal"
                                        class="flex items-center gap-2 min-w-max sm:min-w-0 sm:flex-wrap"
                                    >
                                        <button
                                            type="button"
                                            x-ref="videoTab_0"
                                            role="tab"
                                            :aria-selected="(selectedCategory === 'all').toString()"
                                            :tabindex="selectedCategory === 'all' ? 0 : -1"
                                            @click="selectCategory('all')"
                                            @keydown="handleCategoryKeydown($event, 0)"
                                            :class="selectedCategory === 'all'
                                                ? 'bg-navy text-white border-navy'
                                                : 'bg-surface text-ink-700 border-hairline hover:border-border-strong hover:text-navy-900'"
                                            class="btn-editorial inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-md border text-[14px] font-medium whitespace-nowrap cursor-pointer bg-navy text-white border-navy"
                                        >
                                            <span>Semua</span>
                                            <span
                                                :class="selectedCategory === 'all' ? 'bg-white/15 text-white' : 'bg-warm-stone text-ink-muted'"
                                                class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums bg-white/15 text-white"
                                            >
                                                {{ $video['others']->count() }}
                                            </span>
                                        </button>

                                        @foreach ($video['categories'] as $vCatIdx => $vCat)
                                            <button
                                                type="button"
                                                x-ref="videoTab_{{ $vCatIdx + 1 }}"
                                                role="tab"
                                                :aria-selected="(selectedCategory === @js($vCat['label'])).toString()"
                                                :tabindex="selectedCategory === @js($vCat['label']) ? 0 : -1"
                                                @click="selectCategory(@js($vCat['label']))"
                                                @keydown="handleCategoryKeydown($event, {{ $vCatIdx + 1 }})"
                                                :class="selectedCategory === @js($vCat['label'])
                                                    ? 'bg-navy text-white border-navy'
                                                    : 'bg-surface text-ink-700 border-hairline hover:border-border-strong hover:text-navy-900'"
                                                class="btn-editorial inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-md border text-[14px] font-medium whitespace-nowrap cursor-pointer bg-surface text-ink-700 border-hairline"
                                            >
                                                <span>{{ $vCat['label'] }}</span>
                                                <span
                                                    :class="selectedCategory === @js($vCat['label']) ? 'bg-white/15 text-white' : 'bg-warm-stone text-ink-muted'"
                                                    class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums bg-warm-stone text-ink-muted"
                                                >
                                                    {{ $vCat['count'] }}
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7">
                            @foreach ($video['others'] as $item)
                                @php
                                    $itemCategoryLabel = trim((string) ($item->category_label ?? ''));
                                    $itemDuration = trim((string) ($item->duration ?? ''));
                                    $itemCreatorRole = trim((string) ($item->creator_role ?? ''));
                                    $itemSynopsis = trim((string) ($item->synopsis ?? ''));
                                    $itemPlayable = $item->autoplay_embed_src !== null;
                                @endphp
                                <article
                                    x-show="matchesCategory(@js($itemCategoryLabel))"
                                    class="editorial-card group flex flex-col rounded-lg border border-hairline bg-surface overflow-hidden"
                                >
                                    <div class="aspect-video-stage editorial-zoom bg-navy-950 relative">
                                        @if ($itemPlayable)
                                            <button
                                                type="button"
                                                @click="openVideoById({{ $item->id }}, $event.currentTarget)"
                                                aria-label="Putar video: {{ $item->title }}"
                                                class="group/vbtn relative block h-full w-full text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-light focus-visible:ring-inset"
                                            >
                                                @if ($item->thumbnail_url !== null)
                                                    <img
                                                        src="{{ $item->thumbnail_url }}"
                                                        alt="{{ $item->title }}"
                                                        width="1280"
                                                        height="720"
                                                        loading="lazy"
                                                        decoding="async"
                                                        class="h-full w-full object-cover"
                                                    >
                                                @else
                                                    <div class="h-full w-full bg-navy-900" aria-hidden="true"></div>
                                                @endif

                                                <span class="absolute inset-0 bg-navy-950/35 group-hover/vbtn:bg-navy-950/20 transition-colors duration-150" aria-hidden="true"></span>

                                                <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                                    <span class="inline-flex h-13 w-13 items-center justify-center rounded-full bg-surface/95 text-navy-900 border border-white/70 shadow-md transition-transform duration-150 group-hover/vbtn:scale-105">
                                                        <svg class="h-5 w-5 translate-x-0.5" viewBox="0 0 24 24" fill="currentColor">
                                                            <polygon points="6 4 20 12 6 20 6 4"/>
                                                        </svg>
                                                    </span>
                                                </span>

                                                @if ($itemDuration !== '')
                                                    <span class="absolute bottom-2.5 right-2.5 rounded bg-navy-950/85 px-2 py-0.5 text-[12px] font-medium text-white tabular-nums">
                                                        {{ $itemDuration }}
                                                    </span>
                                                @endif
                                            </button>
                                        @else
                                            <div class="h-full w-full flex items-center justify-center bg-navy-900 text-white/70 text-[13px]">
                                                Video tidak tersedia
                                            </div>
                                        @endif
                                    </div>

                                    <div class="p-5 flex-1 flex flex-col">
                                        <div class="flex items-center justify-between gap-2 text-[13px]">
                                            @if ($itemCategoryLabel !== '')
                                                <span class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-0.5 font-medium text-navy-800 truncate">
                                                    {{ $itemCategoryLabel }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full border border-hairline bg-warm-stone px-2.5 py-0.5 font-medium text-ink-700">
                                                    Video
                                                </span>
                                            @endif

                                            @if ($item->created_at !== null)
                                                <time
                                                    datetime="{{ $item->created_at->format('Y-m-d') }}"
                                                    class="text-ink-muted whitespace-nowrap"
                                                >
                                                    {{ $item->created_at->translatedFormat('d F Y') }}
                                                </time>
                                            @endif
                                        </div>

                                        <h4 class="mt-3 font-editorial text-[20px] leading-[1.3] font-normal text-navy-900 group-hover:text-navy-700 transition-colors duration-150">
                                            @if ($itemPlayable)
                                                <button
                                                    type="button"
                                                    @click="openVideoById({{ $item->id }}, $event.currentTarget)"
                                                    class="text-left cursor-pointer hover:text-navy-700 focus-visible:outline-none focus-visible:underline"
                                                >
                                                    {{ $item->title }}
                                                </button>
                                            @else
                                                {{ $item->title }}
                                            @endif
                                        </h4>

                                        @if ($itemSynopsis !== '')
                                            <p class="mt-2 mb-4 text-[14px] leading-relaxed text-ink-muted line-clamp-2">
                                                {{ $itemSynopsis }}
                                            </p>
                                        @endif

                                        <div class="mt-auto pt-4 border-t border-hairline/70 flex items-center justify-between gap-3 text-[13px]">
                                            <span class="text-ink-muted truncate">
                                                {{ $itemCreatorRole !== '' ? $itemCreatorRole : ($item->provider_label ?? 'Karya Video') }}
                                            </span>

                                            @if ($itemPlayable)
                                                <button
                                                    type="button"
                                                    @click="openVideoById({{ $item->id }}, $event.currentTarget)"
                                                    class="editorial-link inline-flex items-center gap-1 py-1 font-medium text-navy-900 whitespace-nowrap cursor-pointer shrink-0"
                                                >
                                                    <span>Tonton</span>
                                                    <svg class="editorial-arrow h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        {{-- Modal Pemutar Video Ringan & Aksesibel (WAI-ARIA Dialog + Focus Trap) --}}
                        <div
                            x-show="modalOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-navy-950/80"
                            @click.self="closeModal()"
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="video-modal-title"
                            data-surface="dark"
                        >
                            <div
                                x-ref="videoDialog"
                                class="w-full max-w-4xl rounded-lg border border-white/15 bg-navy-950 text-white shadow-2xl overflow-hidden"
                            >
                                <div class="flex items-start justify-between gap-4 px-5 py-4 border-b border-white/10">
                                    <div class="min-w-0">
                                        <h3
                                            id="video-modal-title"
                                            class="font-editorial text-xl sm:text-2xl font-normal text-white leading-snug"
                                            x-text="activeVideo?.title || ''"
                                        ></h3>
                                        <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px] text-white/75">
                                            <span x-show="activeVideo?.category_label" x-text="activeVideo?.category_label"></span>
                                            <span x-show="activeVideo?.duration" class="tabular-nums" x-text="activeVideo?.duration"></span>
                                            <span x-show="activeVideo?.creator_role" x-text="activeVideo?.creator_role"></span>
                                        </p>
                                    </div>

                                    <button
                                        x-ref="closeVideoModal"
                                        type="button"
                                        @click="closeModal()"
                                        aria-label="Tutup pemutar video"
                                        class="btn-editorial shrink-0 inline-flex h-11 w-11 items-center justify-center rounded-md border border-white/20 bg-navy-900 text-white hover:bg-navy-800 hover:border-white/35 cursor-pointer"
                                    >
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="relative aspect-video-stage bg-black">
                                    <div x-ref="modalPlayerHost" class="absolute inset-0 h-full w-full"></div>
                                </div>

                                <div
                                    x-show="activeVideo?.synopsis"
                                    class="px-5 py-4 border-t border-white/10 bg-navy-900/60"
                                >
                                    <p class="text-[14px] text-white/85 leading-relaxed editorial-measure" x-text="activeVideo?.synopsis || ''"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @else
                <div class="mt-8">
                    <x-empty-state
                        icon="video"
                        title="Belum ada karya video terpublikasi"
                        description="Koleksi video profil pembinaan, liputan kegiatan, dan karya audio visual akan ditampilkan di sini setelah disetujui tayang."
                    />
                </div>
            @endif
        </div>
    </section>

    {{-- =========================================================================
         SECTION 7: TENTANG WEBSITE & CATATAN PUBLIKASI (#tentang)
         ========================================================================= --}}
    <section
        id="tentang"
        aria-labelledby="heading-tentang"
        class="bg-surface border-t border-hairline py-16 sm:py-20 lg:py-24"
    >
        <div class="editorial-wrap">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                {{-- Kolom Narasi & Kredit Pengelola --}}
                <div class="lg:col-span-7 space-y-5">
                    <h2
                        id="heading-tentang"
                        class="font-editorial text-[clamp(1.625rem,1.8vw+1rem,2.5rem)] leading-[1.16] font-normal text-navy-900"
                    >
                        {{ $about['title'] }}
                    </h2>

                    @if ($about['paragraphs'] !== [])
                        <div class="space-y-4 text-[16px] leading-[1.7] text-ink-700 editorial-measure">
                            @foreach ($about['paragraphs'] as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if ($about['credit'] !== '')
                        <div class="pt-4 border-t border-hairline flex items-start gap-3">
                            <span class="mt-2.5 w-5 h-px bg-gold shrink-0" aria-hidden="true"></span>
                            <p class="text-[15px] font-medium text-navy-900 leading-relaxed">
                                {{ $about['credit'] }}
                            </p>
                        </div>
                    @endif

                    {{-- Jika gambar Tentang tersedia, letakkan kotak catatan etika di bawah kredit agar gambar tampil bersih di kanan --}}
                    @if ($about['image_url'] !== null && $about['publication_notice'] !== '')
                        <aside
                            aria-labelledby="heading-catatan-publikasi"
                            class="mt-6 rounded-lg border border-navy-100 border-l-4 border-l-navy bg-navy-50/75 p-5 sm:p-6 space-y-2.5"
                        >
                            <div class="flex items-center gap-2.5 text-navy-900">
                                <svg class="h-5 w-5 shrink-0 text-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                                </svg>
                                <h3 id="heading-catatan-publikasi" class="text-[15px] font-semibold text-navy-900">
                                    Catatan Resmi &amp; Etika Publikasi
                                </h3>
                            </div>
                            <p class="text-[14px] sm:text-[15px] leading-relaxed text-ink-700">
                                {{ $about['publication_notice'] }}
                            </p>
                        </aside>
                    @endif
                </div>

                {{-- Kolom Kanan: Foto Tentang (jika diunggah) atau Kotak Catatan Resmi Etika Publikasi --}}
                <div class="lg:col-span-5">
                    @if ($about['image_url'] !== null)
                        <div class="aspect-editorial-card rounded-lg overflow-hidden border border-hairline bg-warm-stone">
                            <img
                                src="{{ $about['image_url'] }}"
                                alt="{{ $about['title'] }}"
                                width="1200"
                                height="900"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover"
                            >
                        </div>
                    @elseif ($about['publication_notice'] !== '')
                        <aside
                            aria-labelledby="heading-catatan-publikasi"
                            class="rounded-lg border border-navy-100 border-l-4 border-l-navy bg-navy-50/75 p-6 sm:p-7 space-y-3"
                        >
                            <div class="flex items-center gap-2.5 text-navy-900">
                                <svg class="h-5 w-5 shrink-0 text-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                                </svg>
                                <h3 id="heading-catatan-publikasi" class="text-[16px] font-semibold text-navy-900">
                                    Catatan Resmi &amp; Etika Publikasi
                                </h3>
                            </div>
                            <p class="text-[15px] leading-relaxed text-ink-700">
                                {{ $about['publication_notice'] }}
                            </p>
                        </aside>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
