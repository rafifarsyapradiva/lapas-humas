@extends('layouts.public')

@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@section('og_type', $seo['og_type'])
@section('og_title', $seo['title'])
@section('og_description', $seo['description'])
@section('twitter_card', 'summary_large_image')
@if ($seo['og_image'] !== '')
    @section('og_image', $seo['og_image'])
    @section('og_image_alt', $seo['og_image_alt'])
@endif

@if (! empty($seo['published_time']))
    @push('head')
        <meta property="article:published_time" content="{{ $seo['published_time'] }}">
    @endpush
@endif

@push('scripts')
    @vite(['resources/js/public-gallery.js'])
@endpush

@php
    $photosCount = count($photos);
    $photographer = trim((string) ($album->photographer ?? ''));
    $categoryName = $album->category?->name ?? 'Dokumentasi';
    $categorySlug = $album->category?->slug ?? '';
    $firstPhotoThumb = $photos[0]['thumb_url'] ?? null;
    $firstPhotoSrcset = public_image_srcset($firstPhotoThumb, [420]);
@endphp

@if (is_string($firstPhotoThumb) && $firstPhotoThumb !== '')
    @push('head')
        <link
            rel="preload"
            as="image"
            href="{{ $firstPhotoThumb }}"
            @if ($firstPhotoSrcset !== null)
                imagesrcset="{{ $firstPhotoSrcset }}"
                imagesizes="(min-width: 1024px) 390px, (min-width: 640px) 46vw, 94vw"
            @endif
            fetchpriority="high"
        >
    @endpush
@endif

@section('content')
    <div
        x-data="editorialAlbumGallery(@js([
            'albumTitle' => $album->title,
            'canonicalUrl' => $canonicalUrl,
            'photos' => $photos,
        ]))"
        @keydown.window="handleKeydown($event)"
        @hashchange.window="syncFromHash()"
    >
        {{-- Pengumuman status aksesibilitas untuk pembaca layar --}}
        <p class="sr-only" aria-live="polite" aria-atomic="true" x-text="liveAnnouncement"></p>

        {{-- =========================================================================
             HEADER DETAIL ALBUM (Breadcrumb, Metadata, Deskripsi & Aksi Berbagi FR-07)
             ========================================================================= --}}
        <section
            data-enter
            aria-labelledby="album-detail-heading"
            class="public-page-header"
        >
            <div class="editorial-wrap py-10 sm:py-12 lg:py-14">
                {{-- Breadcrumb Navigasi --}}
                <nav aria-label="Breadcrumb" class="mb-6">
                    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[14px] text-ink-muted min-w-0">
                        <li class="shrink-0">
                            <a
                                href="{{ route('home') }}"
                                class="editorial-link text-ink-muted hover:text-navy-900"
                            >
                                Beranda
                            </a>
                        </li>
                        <li aria-hidden="true" class="shrink-0 text-border-strong">/</li>
                        <li class="shrink-0">
                            <a
                                href="{{ route('gallery.index') }}"
                                class="editorial-link text-ink-muted hover:text-navy-900"
                            >
                                Foto Acara
                            </a>
                        </li>
                        <li aria-hidden="true" class="shrink-0 text-border-strong">/</li>
                        <li
                            aria-current="page"
                            class="min-w-0 font-medium text-navy-900 truncate max-w-full sm:max-w-md lg:max-w-xl"
                            title="{{ $album->title }}"
                        >
                            {{ $album->title }}
                        </li>
                    </ol>
                </nav>

                <div class="max-w-4xl space-y-5">
                    {{-- Bar Metadata: Kategori, Tanggal Acara, Jumlah Foto & Kredit Fotografer --}}
                    <div
                        data-enter-item
                        class="flex flex-wrap items-center gap-x-4 gap-y-2.5 text-[14px] text-ink-muted"
                    >
                        @if ($categorySlug !== '')
                            <a
                                href="{{ route('gallery.index', ['kategori' => $categorySlug]) }}"
                                class="liquid-glass-pill-idle inline-flex items-center rounded-full px-3.5 py-1 text-[13px] font-medium text-navy-800 transition-colors duration-150"
                            >
                                {{ $categoryName }}
                            </a>
                        @else
                            <span class="liquid-glass-tag inline-flex items-center rounded-full px-3.5 py-1 text-[13px] font-medium text-navy-800">
                                {{ $categoryName }}
                            </span>
                        @endif

                        @if ($album->formatted_event_date !== null)
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4 shrink-0 text-gold-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="17" rx="2"/>
                                    <path stroke-linecap="round" d="M8 2v4M16 2v4M3 9h18"/>
                                </svg>
                                <time datetime="{{ $album->event_date?->format('Y-m-d') }}">
                                    {{ $album->formatted_event_date }}
                                </time>
                            </span>
                        @endif

                        <span class="inline-flex items-center gap-1.5 tabular-nums">
                            <svg class="h-4 w-4 shrink-0 text-gold-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <circle cx="8.5" cy="10" r="1.5"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                            </svg>
                            <span>{{ $photosCount }} foto</span>
                        </span>

                        @if ($photographer !== '')
                            <span class="inline-flex items-start gap-1.5">
                                <svg class="h-4 w-4 shrink-0 text-gold-dark mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h3l2-2h6l2 2h3a2 2 0 012 2v9a2 2 0 01-2 2H4a2 2 0 01-2-2V9a2 2 0 012-2z"/>
                                    <circle cx="12" cy="13" r="3.25"/>
                                </svg>
                                <span>Fotografer: <strong class="font-medium text-ink-900">{{ $photographer }}</strong></span>
                            </span>
                        @endif
                    </div>

                    {{-- Judul Album --}}
                    <h1
                        id="album-detail-heading"
                        data-enter-item
                        style="--enter-delay: 50ms"
                        class="font-editorial text-[clamp(1.875rem,3vw+1rem,3rem)] leading-[1.12] font-normal text-navy-900"
                    >
                        {{ $album->title }}
                    </h1>

                    {{-- Deskripsi Acara Editorial --}}
                    @if ($descriptionParagraphs !== [])
                        <div
                            data-enter-item
                            style="--enter-delay: 100ms"
                            class="space-y-3.5 text-[16px] sm:text-[17px] leading-[1.7] text-ink-700 editorial-measure"
                        >
                            @foreach ($descriptionParagraphs as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Bar Tombol Aksi Berbagi (FR-07 — sejajar penuh dengan tepi kiri & kanan editorial-wrap) --}}
                <div
                    data-enter-item
                    style="--enter-delay: 150ms"
                    class="mt-6 pt-5 border-t border-hairline/70 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3"
                >
                    <button
                        type="button"
                        @click="copyAlbumLink()"
                        class="liquid-glass-pill-active inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-full text-white text-[15px] font-medium hover:brightness-110 transition-[filter,transform] duration-200 cursor-pointer w-full sm:w-auto"
                    >
                        <svg x-show="!albumCopied" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 007.07 0l2.83-2.83a5 5 0 00-7.07-7.07L11 4.93"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 00-7.07 0l-2.83 2.83a5 5 0 007.07 7.07L13 19.07"/>
                        </svg>
                        <svg x-show="albumCopied" x-cloak class="h-4 w-4 shrink-0 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-text="albumCopied ? 'Tautan Disalin' : 'Salin Tautan Album'">Salin Tautan Album</span>
                    </button>

                    <a
                        href="{{ $whatsappShareUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="liquid-glass-pill-idle inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-full text-navy-900 text-[15px] font-medium transition-[background-color,box-shadow] duration-200 w-full sm:w-auto"
                    >
                        <svg class="h-4 w-4 shrink-0 text-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>
                        </svg>
                        <span>Bagikan ke WhatsApp</span>
                    </a>

                    <a
                        href="{{ route('gallery.index') }}"
                        class="liquid-glass-pill-idle btn-editorial inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-full text-ink-700 text-[15px] font-medium hover:text-navy-900 w-full sm:w-auto sm:ml-auto"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                        </svg>
                        <span>Semua Arsip Foto</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- =========================================================================
             GRID FOTO ALBUM (Foto-sentris, Equal Edges, Tanpa Caption di Grid)
             ========================================================================= --}}
        <section
            aria-labelledby="album-photos-heading"
            class="public-band-mist py-12 sm:py-16 lg:py-20"
        >
            <div class="editorial-wrap">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2 mb-7 sm:mb-8">
                    <h2
                        id="album-photos-heading"
                        class="font-editorial text-[clamp(1.5rem,1.4vw+1rem,2rem)] leading-[1.2] font-normal text-navy-900"
                    >
                        Dokumentasi Foto
                    </h2>

                    @if ($photosCount > 0)
                        <p class="text-[14px] text-ink-muted">
                            Pilih foto untuk memperbesar dan melihat keterangan.
                        </p>
                    @endif
                </div>

                @if ($photosCount > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5 lg:gap-6">
                        @foreach ($photos as $photo)
                            @php
                                $photoSrcset = $loop->first
                                    ? $firstPhotoSrcset
                                    : public_image_srcset($photo['thumb_url'] ?? null, [420]);
                            @endphp
                            <button
                                type="button"
                                id="trigger-foto-{{ $photo['id'] }}"
                                data-photo-id="{{ $photo['id'] }}"
                                data-reveal-item
                                data-reveal-stagger
                                @if ($photo['index'] >= 24)
                                    x-show="visibleCount > {{ $photo['index'] }}"
                                    x-cloak
                                @endif
                                @click="openAt({{ $photo['index'] }}, $el)"
                                aria-label="Perbesar foto {{ $photo['number'] }} dari {{ $photosCount }}: {{ $photo['alt'] }}"
                                class="group relative block w-full aspect-editorial-card editorial-zoom rounded-2xl sm:rounded-[20px] overflow-hidden border border-white/70 bg-warm-stone shadow-[0_12px_28px_-14px_rgba(15,36,62,0.22),0_0_0_1px_rgba(15,36,62,0.08)] hover:shadow-[0_18px_36px_-14px_rgba(15,36,62,0.30),0_0_0_1px_rgba(15,36,62,0.14)] text-left cursor-pointer transition-shadow duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy focus-visible:ring-offset-2 focus-visible:ring-offset-warm-paper"
                            >
                                @if ($photo['thumb_url'] !== null)
                                    <img
                                        src="{{ $photo['thumb_url'] }}"
                                        @if ($photoSrcset !== null)
                                            srcset="{{ $photoSrcset }}"
                                            sizes="(min-width: 1024px) 390px, (min-width: 640px) 46vw, 94vw"
                                        @endif
                                        alt="{{ $photo['alt'] }}"
                                        width="720"
                                        height="540"
                                        @if ($loop->first && $photosCount > 1)
                                            fetchpriority="high"
                                            decoding="async"
                                        @else
                                            loading="lazy"
                                            decoding="async"
                                        @endif
                                        class="h-full w-full object-cover"
                                    >
                                @else
                                    <span class="h-full w-full flex items-center justify-center bg-navy-50 text-navy-700/60" aria-hidden="true">
                                        <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                            <circle cx="8.5" cy="10" r="1.5"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                        </svg>
                                    </span>
                                @endif

                                {{-- Indikator perbesar halus bergaya Liquid Glass saat hover/focus --}}
                                <span
                                    aria-hidden="true"
                                    class="liquid-glass-control pointer-events-none top-3 right-3 inline-flex h-10 w-10 items-center justify-center rounded-full text-white opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity duration-200"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/>
                                    </svg>
                                </span>
                            </button>
                        @endforeach
                    </div>

                    @if ($photosCount > 24)
                        <div x-show="visibleCount < photos.length" class="mt-8 text-center">
                            <button
                                type="button"
                                @click="showMorePhotos()"
                                class="liquid-glass-pill-idle btn-editorial inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-2.5 rounded-full text-navy-900 text-[14.5px] font-medium cursor-pointer"
                            >
                                <span>Tampilkan Foto Lainnya (<span class="tabular-nums" x-text="Math.max(0, photos.length - visibleCount)"></span> tersisa)</span>
                            </button>
                        </div>
                    @endif
                @else
                    <div class="liquid-glass-empty ios-bevel-ring rounded-3xl">
                        <x-empty-state
                            icon="photo"
                            title="Belum ada foto pada album ini"
                            description="Foto dokumentasi untuk kegiatan ini sedang dalam proses kurasi dan akan segera ditambahkan."
                        >
                            <x-button variant="outline" :href="route('gallery.index')">
                                Jelajahi Album Lainnya
                            </x-button>
                        </x-empty-state>
                    </div>
                @endif
            </div>
        </section>

        {{-- =========================================================================
             SECTION ALBUM TERKAIT (Hingga 3 Album Terpublikasi Lainnya)
             ========================================================================= --}}
        @if ($relatedAlbums->isNotEmpty())
            <section
                aria-labelledby="heading-album-terkait"
                class="public-band-clear public-cv-auto py-14 sm:py-16 lg:py-20"
            >
                <div class="editorial-wrap">
                    <div data-reveal-item>
                        <x-section-header
                            eyebrow="Dokumentasi Lainnya"
                            title="Album Kegiatan Terkait"
                            heading-id="heading-album-terkait"
                        >
                            <x-slot:actions>
                                <x-button variant="outline" :href="route('gallery.index')">
                                    <span>Lihat Semua Arsip Foto</span>
                                    <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </x-button>
                            </x-slot:actions>
                        </x-section-header>
                    </div>

                    <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7">
                        @foreach ($relatedAlbums as $relatedAlbum)
                            <div data-reveal-item data-reveal-stagger class="flex">
                                <x-public.album-card :album="$relatedAlbum" heading-level="h3" class="w-full" />
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- =========================================================================
             LIGHTBOX INTERAKTIF AKSESIBEL (FR-03 + PRD Fase 2 #foto-{id} + WAI-ARIA Dialog)
             ========================================================================= --}}
        @if ($photosCount > 0)
            <template x-teleport="body">
            <div
                x-ref="lightboxDialog"
                x-show="isOpen"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                role="dialog"
                aria-modal="true"
                :aria-label="dialogLabel"
                data-surface="dark"
                class="fixed inset-0 z-[100] flex flex-col bg-navy-950/90 backdrop-blur-md text-white overscroll-contain"
            >
                {{-- Top Bar Lightbox (Floating Dark iOS 26/27 Liquid Glass Bar) --}}
                <div class="shrink-0 px-3 sm:px-6 pt-3 sm:pt-4">
                    <div class="liquid-glass-dark-bar mx-auto max-w-6xl flex items-center justify-between gap-3 rounded-full px-3 sm:px-4 py-2">
                        <div class="min-w-0 flex items-center gap-3">
                            <span
                                class="liquid-glass-dark-pill inline-flex items-center justify-center rounded-full px-3.5 py-1.5 text-[13.5px] font-medium text-white tabular-nums shrink-0"
                                x-text="counterText"
                            ></span>
                            <p class="hidden md:block font-editorial text-[16px] text-white/90 truncate">
                                {{ $album->title }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="copyActivePhotoLink()"
                                :aria-label="photoCopied ? 'Tautan foto telah disalin' : 'Salin tautan langsung foto ini'"
                                class="liquid-glass-dark-pill inline-flex items-center justify-center gap-2 min-h-[40px] px-3.5 sm:px-4 rounded-full text-white text-[13.5px] font-medium cursor-pointer"
                            >
                                <svg x-show="!photoCopied" class="h-4 w-4 shrink-0 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 007.07 0l2.83-2.83a5 5 0 00-7.07-7.07L11 4.93"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 00-7.07 0l-2.83 2.83a5 5 0 007.07 7.07L13 19.07"/>
                                </svg>
                                <svg x-show="photoCopied" x-cloak class="h-4 w-4 shrink-0 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span class="hidden sm:inline" x-text="photoCopied ? 'Tautan Disalin' : 'Salin Tautan Foto'">Salin Tautan Foto</span>
                            </button>

                            <button
                                x-ref="closeButton"
                                type="button"
                                @click="close()"
                                aria-label="Tutup tampilan foto"
                                class="liquid-glass-dark-pill inline-flex h-10 w-10 items-center justify-center rounded-full text-white cursor-pointer"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Stage Foto Utama (Mendukung Swipe Sentuh Mobile & Klik Backdrop untuk Tutup) --}}
                <div
                    @click.self="close()"
                    @touchstart.passive="onTouchStart($event)"
                    @touchmove.passive="onTouchMove($event)"
                    @touchend="onTouchEnd($event)"
                    @touchcancel="resetSwipe()"
                    class="relative flex-1 min-h-0 flex items-center justify-center px-3 sm:px-20 py-4 overflow-hidden select-none"
                >
                    {{-- Tombol Sebelumnya (iOS Liquid Glass Droplet, >= 640px) --}}
                    @if ($photosCount > 1)
                        <button
                            type="button"
                            @click="prev()"
                            aria-label="Foto sebelumnya"
                            class="liquid-glass-control ios-liquid-droplet ios-bevel-ring hidden sm:inline-flex left-4 lg:left-6 top-1/2 -translate-y-1/2 z-10 h-12 w-12 items-center justify-center rounded-full text-white cursor-pointer"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                            </svg>
                        </button>
                    @endif

                    {{-- Indikator Loading Gambar Resolusi Tinggi --}}
                    <div
                        x-show="imageLoading && !imageError"
                        class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-3 text-white/80"
                        role="status"
                        aria-live="polite"
                    >
                        <svg class="h-8 w-8 animate-spin text-gold-light" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/>
                        </svg>
                        <span class="text-[14px]">Memuat foto resolusi tinggi...</span>
                    </div>

                    {{-- State Gagal Memuat Gambar --}}
                    <div
                        x-show="imageError"
                        x-cloak
                        role="alert"
                        class="liquid-glass-dark-bar rounded-3xl px-6 py-6 text-center max-w-sm space-y-3"
                    >
                        <p class="text-[15px] text-white/90">Foto gagal dimuat. Periksa koneksi jaringan Anda lalu coba lagi.</p>
                        <button
                            type="button"
                            @click="retryLoad()"
                            class="liquid-glass-dark-pill inline-flex items-center justify-center min-h-[44px] px-5 rounded-full text-white text-[14px] font-medium cursor-pointer"
                        >
                            Muat Ulang Foto
                        </button>
                    </div>

                    {{-- Gambar Resolusi Tinggi (dimuat on-demand hanya ketika Lightbox terbuka) --}}
                    <template x-if="isOpen && activePhoto && activePhotoSrc !== ''">
                        <img
                            data-lightbox-img
                            :src="activePhotoSrc"
                            :alt="activePhoto.alt"
                            x-on:load="onImageLoad()"
                            x-on:error="onImageError()"
                            :style="swipeStyle"
                            :class="imageLoading || imageError ? 'opacity-0' : 'opacity-100'"
                            class="max-h-[calc(100dvh-220px)] sm:max-h-[calc(100dvh-196px)] max-w-full w-auto h-auto object-contain rounded-2xl ring-1 ring-white/15 shadow-2xl transition-opacity duration-150"
                            decoding="async"
                            draggable="false"
                        >
                    </template>

                    {{-- Tombol Berikutnya (iOS Liquid Glass Droplet, >= 640px) --}}
                    @if ($photosCount > 1)
                        <button
                            type="button"
                            @click="next()"
                            aria-label="Foto berikutnya"
                            class="liquid-glass-control ios-liquid-droplet ios-bevel-ring hidden sm:inline-flex right-4 lg:right-6 top-1/2 -translate-y-1/2 z-10 h-12 w-12 items-center justify-center rounded-full text-white cursor-pointer"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/>
                            </svg>
                        </button>
                    @endif
                </div>

                {{-- Footer Bar Lightbox: Caption Glass Capsule & Navigasi Sentuh Mobile --}}
                <div class="shrink-0 px-3 sm:px-6 pb-3 sm:pb-4">
                    <div class="liquid-glass-dark-bar mx-auto max-w-3xl rounded-3xl px-5 py-3 text-center">
                        <p
                            x-show="activePhoto && activePhoto.caption !== ''"
                            x-text="activePhoto?.caption || ''"
                            class="text-[14px] sm:text-[15px] leading-relaxed text-white/95"
                        ></p>
                        <p
                            x-show="activePhoto && activePhoto.caption === ''"
                            x-text="activePhoto?.alt || ''"
                            class="text-[13px] sm:text-[14px] leading-relaxed text-white/75"
                        ></p>

                        {{-- Kontrol Navigasi Ramah Mobile (< 640px, hanya dirender bila foto > 1) --}}
                        @if ($photosCount > 1)
                            <div class="mt-3 flex sm:hidden items-center justify-between gap-2.5">
                                <button
                                    type="button"
                                    @click="prev()"
                                    aria-label="Foto sebelumnya"
                                    class="liquid-glass-dark-pill flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-full text-white text-[14px] font-medium cursor-pointer"
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                                    </svg>
                                    <span>Sebelumnya</span>
                                </button>

                                <button
                                    type="button"
                                    @click="next()"
                                    aria-label="Foto berikutnya"
                                    class="liquid-glass-dark-pill flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-full text-white text-[14px] font-medium cursor-pointer"
                                >
                                    <span>Berikutnya</span>
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/>
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            </template>
        @endif
    </div>
@endsection
