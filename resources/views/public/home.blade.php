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
    $heroImages = $hero['images'];
    $heroImageCount = count($heroImages);
    $lcpHeroUrl = $heroImages[0]['url'] ?? null;
    $lcpHeroSrcset = public_image_srcset($lcpHeroUrl, [640, 960]);
    $aboutImgSrcset = public_image_srcset($about['image_url'] ?? null, [640, 960]);

    $albumTabs = array_merge(['all'], $gallery['categories']->pluck('slug')->all());
    $albumCategoryMap = [];
    foreach ($gallery['categories'] as $cat) {
        $albumCategoryMap[$cat->slug] = [
            'name' => $cat->name,
            'count' => (int) $cat->published_albums_count,
        ];
    }

    $aboutPreviewParagraphs = $about['summary_paragraphs'] ?? $about['paragraphs'];
    $hasAboutRightColumn = $about['image_url'] !== null || $about['publication_notice'] !== '';
@endphp

@if (is_string($lcpHeroUrl) && $lcpHeroUrl !== '')
    @push('head')
        <link
            rel="preload"
            as="image"
            href="{{ $lcpHeroUrl }}"
            @if ($lcpHeroSrcset !== null)
                imagesrcset="{{ $lcpHeroSrcset }}"
                imagesizes="(min-width: 1280px) 610px, (min-width: 1024px) 46vw, 94vw"
            @endif
            fetchpriority="high"
        >
    @endpush
@endif

@push('scripts')
    @vite(['resources/js/public-home.js'])
@endpush

@section('content')
    {{-- =========================================================================
         SECTION 2: HERO SECTION (#beranda — FR-01)
         ========================================================================= --}}
    <section
        id="beranda"
        data-enter
        aria-labelledby="hero-heading"
        class="public-hero-band"
    >
        <div class="editorial-wrap py-10 sm:py-14 lg:py-16 xl:py-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 sm:gap-10 lg:gap-12 items-center">
                {{-- Kolom Teks Hero (selalu tampil pertama pada perangkat seluler) --}}
                <div data-gsap-hero-text class="lg:col-span-6 space-y-5 sm:space-y-6">
                    @if ($hero['tagline'] !== '')
                        <p
                            data-enter-item
                            class="inline-flex items-center gap-2.5 text-[13px] font-medium text-gold-dark leading-snug"
                        >
                            <span class="editorial-accent-line w-6 h-px bg-gold shrink-0" aria-hidden="true"></span>
                            <span>{{ $hero['tagline'] }}</span>
                        </p>
                    @endif

                    <h1
                        id="hero-heading"
                        data-enter-item
                        style="--enter-delay: 50ms"
                        class="font-editorial text-[clamp(2.125rem,3.4vw+1rem,3.5rem)] leading-[1.1] font-bold text-navy-900"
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
                        <x-button variant="primary" size="lg" :href="$hero['cta_primary_href']" class="w-full sm:w-auto">
                            <span>{{ $hero['cta_primary_label'] }}</span>
                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </x-button>

                        <x-button variant="outline" size="lg" :href="$hero['cta_secondary_href']" class="w-full sm:w-auto">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <polygon points="6 4 20 12 6 20 6 4" stroke-linejoin="round"/>
                            </svg>
                            <span>{{ $hero['cta_secondary_label'] }}</span>
                        </x-button>
                    </div>
                </div>

                {{-- Kolom Visual / Slideshow Otomatis Hero (tanpa loading="lazy", fetchpriority="high" untuk LCP) --}}
                <div class="lg:col-span-6" data-enter-media>
                    @if ($heroImageCount >= 1)
                        <div
                            x-data="editorialHeroSlideshow({ total: {{ $heroImageCount }}, interval: 2000 })"
                            @mouseenter="pause()"
                            @mouseleave="resume()"
                            @focusin="pause()"
                            @focusout="resume()"
                            :class="{ 'is-paused': paused }"
                            style="--slide-interval: 2000ms"
                            class="ios-bevel-ring relative aspect-[4/3] sm:aspect-[16/11] rounded-[24px] sm:rounded-[28px] overflow-hidden border border-white/75 shadow-[0_24px_52px_-20px_rgba(10,25,43,0.28),0_0_0_1px_rgba(15,36,62,0.08)] bg-warm-stone group"
                            aria-roledescription="carousel"
                            aria-label="Sorotan foto kegiatan Lapas Perempuan Semarang"
                        >
                            @foreach ($heroImages as $heroIndex => $heroImage)
                                @php
                                    $slideSrcset = $heroIndex === 0
                                        ? $lcpHeroSrcset
                                        : public_image_srcset($heroImage['url'], [640, 960]);
                                @endphp
                                <div
                                    class="absolute inset-0 transition-opacity duration-[700ms] ease-in-out"
                                    :class="current === {{ $heroIndex }} ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'"
                                    aria-hidden="{{ $heroIndex === 0 ? 'false' : 'true' }}"
                                    :aria-hidden="(current !== {{ $heroIndex }}).toString()"
                                >
                                    @if ($heroIndex === 0)
                                        <img
                                            src="{{ $heroImage['url'] }}"
                                            @if ($slideSrcset !== null)
                                                srcset="{{ $slideSrcset }}"
                                                sizes="(min-width: 1280px) 610px, (min-width: 1024px) 46vw, 94vw"
                                            @endif
                                            alt="{{ $heroImage['alt'] }}"
                                            width="1600"
                                            height="1100"
                                            fetchpriority="high"
                                            decoding="async"
                                            data-gsap-hero-media
                                            class="h-full w-full object-cover transition-transform duration-[2600ms] ease-out motion-reduce:transition-none"
                                            :class="current === 0 ? 'scale-105' : 'scale-100'"
                                        >
                                    @else
                                        <template x-if="mountedSlides[{{ $heroIndex }}]">
                                            <img
                                                src="{{ $heroImage['url'] }}"
                                                @if ($slideSrcset !== null)
                                                    srcset="{{ $slideSrcset }}"
                                                    sizes="(min-width: 1280px) 610px, (min-width: 1024px) 46vw, 94vw"
                                                @endif
                                                alt="{{ $heroImage['alt'] }}"
                                                width="1600"
                                                height="1100"
                                                decoding="async"
                                                class="h-full w-full object-cover transition-transform duration-[2600ms] ease-out motion-reduce:transition-none"
                                                :class="current === {{ $heroIndex }} ? 'scale-105' : 'scale-100'"
                                            >
                                        </template>
                                    @endif
                                </div>
                            @endforeach

                            @if ($heroImageCount > 1)
                                {{-- Tombol navigasi slide sebelumnya / berikutnya (iOS Liquid Glass Droplet) --}}
                                <button
                                    type="button"
                                    @click="prev()"
                                    aria-label="Foto sebelumnya"
                                    class="liquid-glass-control ios-liquid-droplet ios-bevel-ring absolute left-3 top-1/2 -translate-y-1/2 z-30 inline-flex h-11 w-11 items-center justify-center rounded-full text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/90 cursor-pointer"
                                >
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    @click="next()"
                                    aria-label="Foto berikutnya"
                                    class="liquid-glass-control ios-liquid-droplet ios-bevel-ring absolute right-3 top-1/2 -translate-y-1/2 z-30 inline-flex h-11 w-11 items-center justify-center rounded-full text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/90 cursor-pointer"
                                >
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/>
                                    </svg>
                                </button>

                                {{-- Scrim tipis di bawah agar kapsul indikator selalu kontras --}}
                                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-navy-950/40 via-navy-950/10 to-transparent z-20" aria-hidden="true"></div>

                                {{-- Kapsul Kaca Indikator Slide Otomatis + Progress Bar --}}
                                <div class="pointer-events-none absolute bottom-3.5 inset-x-0 z-30 flex items-center justify-center">
                                    <div
                                        class="pointer-events-auto liquid-glass-capsule ios-liquid-droplet ios-bevel-ring inline-flex items-center justify-center gap-2 rounded-full px-3.5 py-2"
                                        role="tablist"
                                        aria-label="Pilih foto sorotan"
                                    >
                                        @foreach ($heroImages as $dotIndex => $heroImage)
                                            <button
                                                type="button"
                                                role="tab"
                                                aria-label="Tampilkan foto {{ $dotIndex + 1 }} dari {{ $heroImageCount }}"
                                                :aria-selected="(current === {{ $dotIndex }}).toString()"
                                                @click="goTo({{ $dotIndex }})"
                                                class="relative h-1.5 overflow-hidden rounded-full transition-[width,background-color] duration-500 ease-out cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/90"
                                                :class="current === {{ $dotIndex }} ? 'w-9 bg-white/30' : 'w-2.5 bg-white/45 hover:bg-white/80'"
                                            >
                                                <template x-if="current === {{ $dotIndex }}">
                                                    <span class="hero-dot-progress" aria-hidden="true"></span>
                                                </template>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        {{-- Fallback Visual Institusional Elegan saat belum ada gambar Hero maupun Album Publik --}}
                        <div
                            data-surface="dark"
                            class="liquid-glass-footer-panel ios-bevel-ring aspect-[4/3] sm:aspect-[16/11] rounded-[24px] sm:rounded-[28px] bg-navy-900 p-5 sm:p-7"
                        >
                            <div class="h-full w-full rounded-[20px] border border-white/15 p-6 sm:p-8 flex flex-col justify-between">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="liquid-glass-footer-icon inline-flex h-11 w-11 items-center justify-center rounded-xl" aria-hidden="true">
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
    <x-public.stats-ribbon :stats="$stats" />

    {{-- =========================================================================
         SECTION 4: RINGKASAN DOKUMENTASI FOTO ACARA (#foto-acara — FR-02)
         ========================================================================= --}}
    <section
        id="foto-acara"
        aria-labelledby="heading-foto-acara"
        class="public-band-mist py-16 sm:py-20 lg:py-24"
    >
        <div class="editorial-wrap">
            <div data-gsap-header data-gsap-managed>
                <x-section-header
                    :title="$gallery['title']"
                    :description="$gallery['subtitle']"
                    heading-id="heading-foto-acara"
                >
                    <x-slot:actions>
                        <x-button variant="outline" :href="$gallery['archive_href']">
                            <span>Lihat Semua Dokumentasi</span>
                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </x-button>
                    </x-slot:actions>
                </x-section-header>
            </div>

            @if ($gallery['total_published'] > 0 && $gallery['albums']->isNotEmpty())
                <div
                    class="mt-8 sm:mt-10"
                    x-ignore
                    data-lazy-alpine
                    x-data="editorialAlbumShowcase(@js([
                        'tabs' => $albumTabs,
                        'categories' => $albumCategoryMap,
                        'initialItems' => $gallery['initial_items_json'],
                        'initialPagination' => $gallery['pagination'],
                        'totalPublished' => $gallery['total_published'],
                        'endpoint' => $gallery['filter_endpoint'],
                        'archiveBaseUrl' => $gallery['archive_href'],
                    ]))"
                >
                    {{-- Bar Filter Kategori Dinamis (WAI-ARIA Tablist + Sliding Liquid Glass Pill) --}}
                    @if ($gallery['categories']->isNotEmpty())
                        <div class="editorial-pill-scroll overflow-x-auto pt-1.5 pb-2.5 -mt-1.5 -mb-2.5 -mx-1.5 px-1.5">
                            <div
                                x-ref="albumTabTrack"
                                role="tablist"
                                aria-label="Filter kategori dokumentasi foto"
                                aria-orientation="horizontal"
                                class="liquid-glass-track ios-liquid-refract ios-bevel-ring inline-flex items-center gap-1 min-w-max sm:min-w-0 sm:flex-wrap"
                            >
                                <span
                                    x-show="pillReady"
                                    x-cloak
                                    :class="{ 'is-animated': pillAnimated, 'is-sliding': pillSliding }"
                                    :style="pillStyle"
                                    aria-hidden="true"
                                    class="liquid-glass-pill"
                                ></span>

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
                                        ? (pillReady ? 'text-white border-transparent' : 'bg-navy text-white border-navy')
                                        : 'bg-transparent text-ink-700 border-transparent hover:text-navy-900'"
                                    class="relative z-10 inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-[14px] font-medium whitespace-nowrap cursor-pointer transition-colors duration-200"
                                >
                                    <span>Semua</span>
                                    <span
                                        :class="activeCategory === 'all' ? 'bg-white/20 text-white' : 'bg-navy-900/6 text-ink-muted'"
                                        class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums transition-colors duration-200"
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
                                        :aria-selected="(activeCategory === @js($category->slug)).toString()"
                                        :tabindex="activeCategory === @js($category->slug) ? 0 : -1"
                                        @click="selectCategory(@js($category->slug))"
                                        @keydown="handleTabKeydown($event, {{ $catIndex + 1 }})"
                                        :class="activeCategory === @js($category->slug)
                                            ? (pillReady ? 'text-white border-transparent' : 'bg-navy text-white border-navy')
                                            : 'bg-transparent text-ink-700 border-transparent hover:text-navy-900'"
                                        class="relative z-10 inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-[14px] font-medium whitespace-nowrap cursor-pointer transition-colors duration-200"
                                    >
                                        <span>{{ $category->name }}</span>
                                        <span
                                            :class="activeCategory === @js($category->slug) ? 'bg-white/20 text-white' : 'bg-navy-900/6 text-ink-muted'"
                                            class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums transition-colors duration-200"
                                        >
                                            {{ (int) $category->published_albums_count }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <p class="sr-only" aria-live="polite" x-text="statusMessage"></p>

                    <div
                        id="album-grid-panel"
                        x-ref="albumGridPanel"
                        role="tabpanel"
                        :aria-labelledby="activeCategory === 'all' ? 'album-tab-all' : 'album-tab-' + activeCategory"
                        class="mt-6 sm:mt-8 scroll-mt-24"
                    >
                        {{-- Grid SSR Default (Tab "Semua" Halaman 1) memakai komponen reusable album-card --}}
                        <div
                            x-show="isShowingInitialGrid"
                            x-transition:enter="transition-[opacity,filter,transform] ease-out duration-350"
                            x-transition:enter-start="opacity-0 blur-[6px] translate-y-2 scale-[0.99]"
                            x-transition:enter-end="opacity-100 blur-0 translate-y-0 scale-100"
                            class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7"
                        >
                            @foreach ($gallery['albums'] as $albumIndex => $album)
                                <div
                                    data-gsap-curtain
                                    data-gsap-managed
                                    class="flex"
                                >
                                    <x-public.album-card :album="$album" heading-level="h3" class="w-full" />
                                </div>
                            @endforeach
                        </div>

                        {{-- Grid Dinamis Hasil Filter Kategori & Pagination (Alpine.js, bebas x-html) --}}
                        <div x-show="!isShowingInitialGrid" x-cloak>
                            {{-- Skeleton Loading --}}
                            <div
                                x-show="loading"
                                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7"
                                aria-busy="true"
                            >
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="liquid-glass-card rounded-[22px] overflow-hidden animate-pulse">
                                        <div class="aspect-editorial-card bg-navy-900/[0.06]"></div>
                                        <div class="p-5 space-y-3">
                                            <div class="h-4 w-24 rounded-full bg-navy-900/[0.07]"></div>
                                            <div class="h-6 w-11/12 rounded-lg bg-navy-900/[0.07]"></div>
                                            <div class="h-4 w-1/2 rounded-full bg-navy-900/[0.06]"></div>
                                        </div>
                                    </div>
                                @endfor
                            </div>

                            {{-- State Error Jaringan --}}
                            <div
                                x-show="!loading && error !== ''"
                                role="alert"
                                class="liquid-glass-panel rounded-3xl border border-danger-border/70 px-6 py-8 text-center"
                            >
                                <p class="text-[15px] font-medium text-danger" x-text="error"></p>
                                <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                                    <button
                                        type="button"
                                        @click="retryCategory()"
                                        class="liquid-glass-pill-active inline-flex items-center justify-center min-h-[44px] px-5 py-2 rounded-full text-white text-[14px] font-medium cursor-pointer"
                                    >
                                        Coba Lagi
                                    </button>
                                    <a
                                        :href="archiveUrl"
                                        class="liquid-glass-pill-idle inline-flex items-center justify-center min-h-[44px] px-5 py-2 rounded-full text-navy-900 text-[14px] font-medium"
                                    >
                                        Buka Arsip Kategori
                                    </a>
                                </div>
                            </div>

                            {{-- Empty State Kategori Tanpa Album Publik --}}
                            <div
                                x-show="!loading && error === '' && items.length === 0"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 translate-y-1.5"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="liquid-glass-empty ios-bevel-ring rounded-3xl px-6 py-12 text-center"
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
                                        class="liquid-glass-pill-active inline-flex items-center justify-center min-h-[44px] px-5 py-2 rounded-full text-white text-[14px] font-medium cursor-pointer"
                                    >
                                        Tampilkan Semua Kategori
                                    </button>
                                </div>
                            </div>

                            {{-- Kartu Album Terfilter --}}
                            <div
                                x-show="!loading && error === '' && items.length > 0"
                                x-transition:enter="transition-[opacity,filter,transform] ease-out duration-350"
                                x-transition:enter-start="opacity-0 blur-[6px] translate-y-2 scale-[0.99]"
                                x-transition:enter-end="opacity-100 blur-0 translate-y-0 scale-100"
                                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7"
                            >
                                <template x-for="album in items" :key="album.id">
                                    <article class="editorial-card liquid-glass-card group relative flex flex-col rounded-[22px] overflow-hidden">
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
                                                    class="liquid-glass-tag inline-flex items-center rounded-full px-2.5 py-0.5 font-medium text-navy-800 truncate"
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

                                            <div class="mt-auto pt-4 border-t border-navy-900/[0.08] flex items-center justify-between gap-3 text-[14px]">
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

                    {{-- Ringkasan Jumlah & Navigasi Pagination Editorial Landing Page --}}
                    <div class="mt-8 pt-6 border-t border-navy-900/[0.08]">
                        {{-- Navigasi Pagination Penuh (saat total album > 1 halaman) --}}
                        <nav
                            x-show="pagination.has_pages"
                            x-cloak
                            role="navigation"
                            aria-label="Navigasi halaman album dokumentasi beranda"
                            class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
                        >
                            <p class="text-[14px] text-ink-muted tabular-nums text-center sm:text-left">
                                Menampilkan
                                <span class="font-medium text-navy-900" x-text="pagination.from"></span>–<span class="font-medium text-navy-900" x-text="pagination.to"></span>
                                dari
                                <span class="font-medium text-navy-900" x-text="pagination.total"></span>
                                album<span x-show="activeCategory !== 'all'"> pada kategori <strong class="font-medium text-navy-900" x-text="activeCategoryName"></strong></span>
                            </p>

                            {{-- Navigasi Ringkas Mobile (< 640px) --}}
                            <div class="flex sm:hidden items-center justify-between gap-2">
                                <button
                                    type="button"
                                    @click="goToPage(pagination.current_page - 1)"
                                    :disabled="!pagination.has_prev || loading"
                                    class="btn-editorial inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-full text-[14px] font-medium"
                                    :class="!pagination.has_prev || loading
                                        ? 'border border-navy-900/[0.06] bg-white/30 text-ink-muted/65 cursor-not-allowed'
                                        : 'liquid-glass-pill-idle text-navy-900 cursor-pointer'"
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                                    </svg>
                                    <span>Sebelumnya</span>
                                </button>

                                <span
                                    class="text-[13px] font-medium text-ink-muted tabular-nums whitespace-nowrap"
                                    x-text="`Hal. ${pagination.current_page} / ${pagination.last_page}`"
                                ></span>

                                <button
                                    type="button"
                                    @click="goToPage(pagination.current_page + 1)"
                                    :disabled="!pagination.has_more || loading"
                                    class="btn-editorial inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-full text-[14px] font-medium"
                                    :class="!pagination.has_more || loading
                                        ? 'border border-navy-900/[0.06] bg-white/30 text-ink-muted/65 cursor-not-allowed'
                                        : 'liquid-glass-pill-idle text-navy-900 cursor-pointer'"
                                >
                                    <span>Berikutnya</span>
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </button>
                            </div>

                            {{-- Navigasi Nomor Halaman Lengkap (>= 640px) --}}
                            <div class="hidden sm:flex items-center gap-1.5 flex-wrap justify-end">
                                <button
                                    type="button"
                                    @click="goToPage(pagination.current_page - 1)"
                                    :disabled="!pagination.has_prev || loading"
                                    aria-label="Halaman sebelumnya"
                                    class="btn-editorial inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-full text-[14px] font-medium"
                                    :class="!pagination.has_prev || loading
                                        ? 'border border-navy-900/[0.06] bg-white/30 text-ink-muted/65 cursor-not-allowed'
                                        : 'liquid-glass-pill-idle text-navy-900 cursor-pointer'"
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                                    </svg>
                                    <span>Sebelumnya</span>
                                </button>

                                <template x-for="(entry, entryIndex) in visiblePages" :key="`page-entry-${entryIndex}-${entry}`">
                                    <span class="inline-flex">
                                        <template x-if="entry === '...'">
                                            <span
                                                aria-hidden="true"
                                                class="inline-flex items-center justify-center min-h-[44px] min-w-[36px] px-2 text-[14px] text-ink-muted select-none"
                                            >
                                                &hellip;
                                            </span>
                                        </template>
                                        <template x-if="entry !== '...' && entry === pagination.current_page">
                                            <span
                                                aria-current="page"
                                                class="liquid-glass-pill-active inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-full text-white text-[14px] font-semibold tabular-nums select-none"
                                                x-text="entry"
                                            ></span>
                                        </template>
                                        <template x-if="entry !== '...' && entry !== pagination.current_page">
                                            <button
                                                type="button"
                                                @click="goToPage(entry)"
                                                :disabled="loading"
                                                :aria-label="`Halaman ${entry}`"
                                                class="liquid-glass-pill-idle btn-editorial inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-full text-ink-700 text-[14px] font-medium tabular-nums hover:text-navy-900 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                                x-text="entry"
                                            ></button>
                                        </template>
                                    </span>
                                </template>

                                <button
                                    type="button"
                                    @click="goToPage(pagination.current_page + 1)"
                                    :disabled="!pagination.has_more || loading"
                                    aria-label="Halaman berikutnya"
                                    class="btn-editorial inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-full text-[14px] font-medium"
                                    :class="!pagination.has_more || loading
                                        ? 'border border-navy-900/[0.06] bg-white/30 text-ink-muted/65 cursor-not-allowed'
                                        : 'liquid-glass-pill-idle text-navy-900 cursor-pointer'"
                                >
                                    <span>Berikutnya</span>
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </button>
                            </div>
                        </nav>

                        {{-- Ringkasan Tunggal (saat hasil <= 1 halaman) --}}
                        <p x-show="!pagination.has_pages" class="text-[14px] text-ink-muted tabular-nums">
                            <span x-show="activeCategory === 'all'">
                                Menampilkan {{ $gallery['albums']->count() }} dari {{ $gallery['total_published'] }} album kegiatan terpublikasi.
                            </span>
                            <span x-show="activeCategory !== 'all'" x-cloak>
                                Kategori <strong class="font-medium text-navy-900" x-text="activeCategoryName"></strong>
                                (<span class="tabular-nums" x-text="totalInCategory"></span> album terpublikasi).
                            </span>
                        </p>
                    </div>
                </div>
            @else
                <div class="mt-8 liquid-glass-empty ios-bevel-ring rounded-3xl">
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
         SECTION 5: RINGKASAN HIGHLIGHT INSTAGRAM (#instagram — FR-04, FR-08)
         ========================================================================= --}}
    <section
        id="instagram"
        aria-labelledby="heading-instagram"
        class="public-band-clear py-16 sm:py-20 lg:py-24"
    >
        <div class="editorial-wrap">
            <div data-gsap-header data-gsap-managed>
                <x-section-header
                    :eyebrow="$instagram['handle']"
                    :title="$instagram['title']"
                    :description="$instagram['description']"
                    heading-id="heading-instagram"
                >
                    <x-slot:actions>
                        <x-button variant="outline" :href="$instagram['page_href']">
                            <span>Lihat Semua Berita</span>
                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </x-button>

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
            </div>

            @if ($instagram['highlights']->isNotEmpty())
                <div
                    x-ignore
                    data-lazy-alpine
                    x-data="editorialInstagramShowcase(@js([
                        'handle' => $instagram['handle'],
                        'highlights' => $instagram['highlights_json'],
                    ]))"
                    @keydown.window="handleModalKeydown($event)"
                    class="mt-8 sm:mt-10"
                >
                    <div class="public-cv-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7">
                        @foreach ($instagram['highlights'] as $igIndex => $highlight)
                            <div
                                data-gsap-curtain
                                data-gsap-managed
                                class="flex"
                            >
                                <x-public.instagram-card
                                    :highlight="$highlight"
                                    :handle="$instagram['handle']"
                                    class="w-full"
                                />
                            </div>
                        @endforeach
                    </div>

                    <x-public.instagram-preview-modal :handle="$instagram['handle']" />
                </div>
            @else
                <div class="mt-8 liquid-glass-empty ios-bevel-ring rounded-3xl">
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
         SECTION 6: RINGKASAN GALERI VIDEO KARYA (#video — FR-05 & Facade Player)
         ========================================================================= --}}
    <section
        id="video"
        aria-labelledby="heading-video"
        class="public-band-warm py-16 sm:py-20 lg:py-24"
    >
        <div class="editorial-wrap">
            <div data-gsap-header data-gsap-managed>
                <x-section-header
                    :title="$video['title']"
                    :description="$video['subtitle']"
                    heading-id="heading-video"
                >
                    <x-slot:actions>
                        <x-button variant="outline" :href="$video['page_href']">
                            <span>Lihat Semua Video</span>
                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </x-button>
                    </x-slot:actions>
                </x-section-header>
            </div>

            @if ($video['featured'] !== null)
                @php
                    $showcaseVideos = collect([$video['featured']])
                        ->merge($video['others'])
                        ->filter()
                        ->unique('id')
                        ->take(3)
                        ->values();
                    $showcaseVideoIds = $showcaseVideos->pluck('id')->all();
                    $remainingVideos = $video['others']
                        ->reject(static fn ($item): bool => in_array($item->id, $showcaseVideoIds, true))
                        ->values();
                    $remainingVideosJson = collect($video['other_videos_json'])
                        ->reject(static fn (array $item): bool => in_array($item['id'] ?? null, $showcaseVideoIds, true))
                        ->values()
                        ->all();
                    $remainingCategories = $remainingVideos
                        ->map(static fn ($item): string => trim((string) ($item->category_label ?? '')))
                        ->filter(static fn (string $label): bool => $label !== '')
                        ->countBy()
                        ->map(static fn (int $count, string $label): array => [
                            'label' => $label,
                            'count' => $count,
                        ])
                        ->values()
                        ->all();
                    $remainingVideoFilterTabs = array_merge(
                        ['all'],
                        array_column($remainingCategories, 'label')
                    );
                @endphp

                {{-- 6A. Etalase 3 Video Portrait 9:16 langsung di atas bidang section (swipe horizontal di mobile, 3 kolom di desktop) --}}
                <div class="public-cv-auto mt-8 sm:mt-10" x-ignore data-lazy-alpine>
                    <div
                        data-gsap-video-showcase
                        class="editorial-pill-scroll flex md:grid md:grid-cols-3 gap-5 sm:gap-6 lg:gap-8 overflow-x-auto md:overflow-visible snap-x snap-mandatory pb-1 md:pb-0"
                    >
                        @foreach ($showcaseVideos as $videoIdx => $showcaseVideo)
                            <div
                                data-gsap-video-col
                                class="flex w-[72vw] max-w-[245px] sm:w-[255px] sm:max-w-none shrink-0 snap-start md:w-auto md:shrink"
                            >
                                <div data-gsap-curtain data-gsap-managed class="w-full h-full">
                                    <x-public.featured-video
                                        :video="$showcaseVideo"
                                        heading-level="h3"
                                        variant="portrait-card"
                                        class="w-full"
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($showcaseVideos->count() > 1)
                        <p class="mt-3 pt-2.5 border-t border-hairline/70 text-[12px] text-ink-muted flex items-center justify-end gap-1 md:hidden" aria-hidden="true">
                            <span>Geser untuk video lainnya</span>
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </p>
                    @endif
                </div>

                {{-- 6B. Ringkasan Video Lainnya (bila lebih dari 3 video) + Modal Cinema Facade Player --}}
                @if ($remainingVideos->isNotEmpty())
                    <div
                        class="mt-12 sm:mt-14"
                        x-ignore
                        data-lazy-alpine
                        x-data="editorialVideoGallery(@js([
                            'categories' => $remainingVideoFilterTabs,
                            'videos' => $remainingVideosJson,
                        ]))"
                        @editorial-video-modal-close.window="closeModal()"
                        @keydown.window="handleModalKeydown($event)"
                    >
                        <div class="space-y-4 sm:space-y-5">
                            <h3 class="font-editorial text-[22px] sm:text-[26px] leading-[1.2] font-bold text-navy-900">
                                Video Terbaru Lainnya
                            </h3>

                            @if (count($remainingCategories) > 1)
                                <div class="editorial-pill-scroll overflow-x-auto pt-1.5 pb-2.5 -mt-1.5 -mb-2.5 -mx-1.5 px-1.5">
                                    <div
                                        x-ref="videoTabTrack"
                                        role="tablist"
                                        aria-label="Filter jenis video"
                                        aria-orientation="horizontal"
                                        class="liquid-glass-track ios-liquid-refract ios-bevel-ring inline-flex items-center gap-1 min-w-max sm:min-w-0 sm:flex-wrap"
                                    >
                                        <span
                                            x-show="pillReady"
                                            x-cloak
                                            :class="{ 'is-animated': pillAnimated, 'is-sliding': pillSliding }"
                                            :style="pillStyle"
                                            aria-hidden="true"
                                            class="liquid-glass-pill"
                                        ></span>

                                        <button
                                            type="button"
                                            x-ref="videoTab_0"
                                            role="tab"
                                            :aria-selected="(selectedCategory === 'all').toString()"
                                            :tabindex="selectedCategory === 'all' ? 0 : -1"
                                            @click="selectCategory('all')"
                                            @keydown="handleCategoryKeydown($event, 0)"
                                            :class="selectedCategory === 'all'
                                                ? (pillReady ? 'text-white border-transparent' : 'bg-navy text-white border-navy')
                                                : 'bg-transparent text-ink-700 border-transparent hover:text-navy-900'"
                                            class="relative z-10 inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-[14px] font-medium whitespace-nowrap cursor-pointer transition-colors duration-200"
                                        >
                                            <span>Semua</span>
                                            <span
                                                :class="selectedCategory === 'all' ? 'bg-white/20 text-white' : 'bg-navy-900/6 text-ink-muted'"
                                                class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums transition-colors duration-200"
                                            >
                                                {{ $remainingVideos->count() }}
                                            </span>
                                        </button>

                                        @foreach ($remainingCategories as $vCatIdx => $vCat)
                                            <button
                                                type="button"
                                                x-ref="videoTab_{{ $vCatIdx + 1 }}"
                                                role="tab"
                                                :aria-selected="(selectedCategory === @js($vCat['label'])).toString()"
                                                :tabindex="selectedCategory === @js($vCat['label']) ? 0 : -1"
                                                @click="selectCategory(@js($vCat['label']))"
                                                @keydown="handleCategoryKeydown($event, {{ $vCatIdx + 1 }})"
                                                :class="selectedCategory === @js($vCat['label'])
                                                    ? (pillReady ? 'text-white border-transparent' : 'bg-navy text-white border-navy')
                                                    : 'bg-transparent text-ink-700 border-transparent hover:text-navy-900'"
                                                class="relative z-10 inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full border text-[14px] font-medium whitespace-nowrap cursor-pointer transition-colors duration-200"
                                            >
                                                <span>{{ $vCat['label'] }}</span>
                                                <span
                                                    :class="selectedCategory === @js($vCat['label']) ? 'bg-white/20 text-white' : 'bg-navy-900/6 text-ink-muted'"
                                                    class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[12px] tabular-nums transition-colors duration-200"
                                                >
                                                    {{ $vCat['count'] }}
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="public-cv-auto mt-6 sm:mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7">
                            @foreach ($remainingVideos as $item)
                                <x-public.video-card
                                    :video="$item"
                                    heading-level="h4"
                                    :client-filter="true"
                                    data-reveal-item
                                    data-reveal-stagger
                                />
                            @endforeach
                        </div>

                        <x-public.video-modal />
                    </div>
                @endif
            @else
                <div class="mt-8 liquid-glass-empty ios-bevel-ring rounded-3xl">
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
         SECTION 7: RINGKASAN TENTANG WEBSITE & CATATAN PUBLIKASI (#tentang)
         ========================================================================= --}}
    <section
        id="tentang"
        aria-labelledby="heading-tentang"
        class="public-band-clear public-cv-auto py-16 sm:py-20 lg:py-24"
    >
        <div class="editorial-wrap">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                {{-- Kolom Narasi Ringkas, Kredit Pengelola & CTA Halaman Tentang --}}
                <div data-gsap-header data-gsap-managed class="{{ $hasAboutRightColumn ? 'lg:col-span-7' : 'lg:col-span-12' }} space-y-5">
                    <h2
                        id="heading-tentang"
                        class="font-editorial text-[clamp(1.625rem,1.8vw+1rem,2.5rem)] leading-[1.16] font-bold text-navy-900"
                    >
                        {{ $about['title'] }}
                    </h2>

                    @if ($aboutPreviewParagraphs !== [])
                        <div class="space-y-4 text-[16px] leading-[1.7] text-ink-700 editorial-measure">
                            @foreach ($aboutPreviewParagraphs as $paragraph)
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

                    @if ($about['image_url'] !== null && $about['publication_notice'] !== '')
                        <x-public.publication-notice
                            :notice="$about['publication_notice']"
                            heading-id="heading-catatan-publikasi"
                            :compact="true"
                            class="mt-6"
                        />
                    @endif

                    <div class="pt-2">
                        <x-button variant="outline" :href="$about['page_href']" class="w-full sm:w-auto">
                            <span>Selengkapnya Tentang Portal &amp; Etika Publikasi</span>
                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </x-button>
                    </div>
                </div>

                {{-- Kolom Kanan: Foto Tentang (jika diunggah) atau Kotak Catatan Resmi Etika Publikasi --}}
                @if ($hasAboutRightColumn)
                    <div data-gsap-curtain data-gsap-managed class="lg:col-span-5">
                        @if ($about['image_url'] !== null)
                            <div data-gsap-parallax class="liquid-glass-media-frame ios-bevel-ring aspect-editorial-card rounded-[24px] bg-warm-stone">
                                <img
                                    src="{{ $about['image_url'] }}"
                                    @if ($aboutImgSrcset !== null)
                                        srcset="{{ $aboutImgSrcset }}"
                                        sizes="(min-width: 1024px) 480px, 94vw"
                                    @endif
                                    alt="{{ $about['title'] }}"
                                    width="1200"
                                    height="900"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                        @elseif ($about['publication_notice'] !== '')
                            <x-public.publication-notice
                                :notice="$about['publication_notice']"
                                heading-id="heading-catatan-publikasi"
                            />
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
