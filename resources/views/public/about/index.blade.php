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
    $aboutImgSrcset = public_image_srcset($about['image_url'] ?? null, [640, 960]);
@endphp

@if (is_string($about['image_url'] ?? null) && $about['image_url'] !== '')
    @push('head')
        <link
            rel="preload"
            as="image"
            href="{{ $about['image_url'] }}"
            @if ($aboutImgSrcset !== null)
                imagesrcset="{{ $aboutImgSrcset }}"
                imagesizes="(min-width: 1024px) 480px, 94vw"
            @endif
            fetchpriority="high"
        >
    @endpush
@endif

@section('content')
    {{-- =========================================================================
         EDITORIAL HEADER HALAMAN TENTANG WEBSITE & CATATAN PUBLIKASI
         ========================================================================= --}}
    <section
        data-enter
        aria-labelledby="about-page-heading"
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
                        Tentang
                    </li>
                </ol>
            </nav>

            <div class="max-w-3xl space-y-3">
                <p
                    data-enter-item
                    class="inline-flex items-center gap-2.5 text-[13px] font-medium text-gold-dark leading-snug"
                >
                    <span class="w-6 h-px bg-gold shrink-0" aria-hidden="true"></span>
                    <span>Profil &amp; Tata Kelola Dokumentasi</span>
                </p>

                <h1
                    id="about-page-heading"
                    data-enter-item
                    style="--enter-delay: 50ms"
                    class="font-editorial text-[clamp(2rem,3vw+1rem,3.125rem)] leading-[1.12] font-normal text-navy-900"
                >
                    {{ $about['title'] }}
                </h1>

                @if ($about['tagline'] !== '')
                    <p
                        data-enter-item
                        style="--enter-delay: 100ms"
                        class="text-[16px] sm:text-[18px] leading-relaxed text-ink-muted editorial-measure"
                    >
                        {{ $about['tagline'] }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    {{-- =========================================================================
         BLOK UTAMA 2 KOLOM: NARASI LENGKAP, KREDIT, FOTO & CATATAN ETIKA PUBLIKASI
         ========================================================================= --}}
    <section
        aria-labelledby="about-narrative-heading"
        class="public-band-clear py-12 sm:py-16 lg:py-20"
    >
        <div class="editorial-wrap">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                {{-- Kolom Kiri: Narasi Lengkap & Kredit Pengelola --}}
                <div data-reveal-item class="lg:col-span-7 space-y-6">
                    <h2 id="about-narrative-heading" class="sr-only">
                        Penjelasan Portal dan Etika Publikasi
                    </h2>

                    @if ($about['paragraphs'] !== [])
                        <div class="space-y-4 text-[16px] sm:text-[17px] leading-[1.75] text-ink-700 editorial-measure">
                            @foreach ($about['paragraphs'] as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if ($about['credit'] !== '')
                        <div class="pt-5 border-t border-hairline flex items-start gap-3">
                            <span class="mt-2.5 w-5 h-px bg-gold shrink-0" aria-hidden="true"></span>
                            <p class="text-[15px] font-medium text-navy-900 leading-relaxed">
                                {{ $about['credit'] }}
                            </p>
                        </div>
                    @endif

                    {{-- Jika gambar Tentang tersedia, tampilkan Catatan Resmi & Etika Publikasi menonjol di bawah kredit --}}
                    @if ($about['image_url'] !== null && $about['publication_notice'] !== '')
                        <x-public.publication-notice
                            :notice="$about['publication_notice']"
                            heading-id="about-publication-notice-heading"
                        />
                    @endif
                </div>

                {{-- Kolom Kanan: Foto Tentang (jika diunggah) atau Kotak Catatan Resmi Etika Publikasi --}}
                <div data-reveal-item style="--reveal-delay: 90ms" class="lg:col-span-5">
                    @if ($about['image_url'] !== null)
                        <div class="liquid-glass-media-frame ios-bevel-ring aspect-editorial-card rounded-[24px] bg-warm-stone">
                            <img
                                src="{{ $about['image_url'] }}"
                                @if ($aboutImgSrcset !== null)
                                    srcset="{{ $aboutImgSrcset }}"
                                    sizes="(min-width: 1024px) 480px, 94vw"
                                @endif
                                alt="{{ $about['title'] }}"
                                width="1200"
                                height="900"
                                fetchpriority="high"
                                decoding="async"
                                class="h-full w-full object-cover"
                            >
                        </div>
                    @elseif ($about['publication_notice'] !== '')
                        <x-public.publication-notice
                            :notice="$about['publication_notice']"
                            heading-id="about-publication-notice-heading"
                        />
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================================
         PITA RINGKASAN STATISTIK DINAMIS (AUTO / MANUAL DARI SITE_SETTINGS)
         ========================================================================= --}}
    <x-public.stats-ribbon
        :stats="$stats"
        aria-label="Ringkasan statistik transparansi dokumentasi portal"
    />

    {{-- =========================================================================
         KANAL RESMI, KONTAK PENGELOLA & TAUTAN CEPAT JELAJAHI PORTAL
         ========================================================================= --}}
    <section
        aria-labelledby="about-channels-heading"
        class="public-band-mist public-cv-auto py-14 sm:py-16 lg:py-20"
    >
        <div class="editorial-wrap">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                {{-- Kolom Kiri: Kanal Resmi & Kontak Pengelola (iOS 26/27 Liquid Glass) --}}
                <div data-reveal-item class="lg:col-span-6 liquid-glass-panel ios-bevel-ring rounded-3xl p-6 sm:p-8 space-y-6">
                    <div class="relative z-10 space-y-6">
                    <div class="space-y-2">
                        <p class="inline-flex items-center gap-2.5 text-[13px] font-medium text-gold-dark">
                            <span class="w-5 h-px bg-gold shrink-0" aria-hidden="true"></span>
                            <span>Korespondensi &amp; Media Resmi</span>
                        </p>
                        <h2
                            id="about-channels-heading"
                            class="font-editorial text-[24px] sm:text-[28px] leading-[1.2] font-normal text-navy-900"
                        >
                            Kanal Resmi &amp; Kontak Pengelola
                        </h2>
                    </div>

                    <dl class="divide-y divide-navy-900/[0.08] text-[15px]">
                        <div class="py-3.5 first:pt-0 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <dt class="flex items-center gap-2.5 text-[14px] font-medium text-ink-muted">
                                <span class="liquid-glass-squircle inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-gold-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                                        <circle cx="12" cy="12" r="4"/>
                                        <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                    </svg>
                                </span>
                                <span>Instagram Resmi</span>
                            </dt>
                            <dd>
                                <a
                                    href="{{ $channels['instagram_profile_href'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="editorial-link inline-flex items-center gap-2 font-medium text-navy-900 hover:text-navy-700"
                                >
                                    <span>{{ $channels['instagram_handle'] }}</span>
                                </a>
                            </dd>
                        </div>

                        @if ($channels['contact_email'] !== '')
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <dt class="flex items-center gap-2.5 text-[14px] font-medium text-ink-muted">
                                    <span class="liquid-glass-squircle inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-gold-dark" aria-hidden="true">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6"/>
                                        </svg>
                                    </span>
                                    <span>Email</span>
                                </dt>
                                <dd>
                                    <a
                                        href="mailto:{{ $channels['contact_email'] }}"
                                        class="editorial-link font-medium text-navy-900 hover:text-navy-700 break-all"
                                    >
                                        {{ $channels['contact_email'] }}
                                    </a>
                                </dd>
                            </div>
                        @endif

                        @if ($channels['contact_whatsapp'] !== '' && $channels['contact_whatsapp_digits'] !== '')
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <dt class="flex items-center gap-2.5 text-[14px] font-medium text-ink-muted">
                                    <span class="liquid-glass-squircle inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-teal" aria-hidden="true">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>
                                        </svg>
                                    </span>
                                    <span>WhatsApp</span>
                                </dt>
                                <dd>
                                    <a
                                        href="https://wa.me/{{ $channels['contact_whatsapp_digits'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="editorial-link font-medium text-navy-900 hover:text-navy-700"
                                    >
                                        {{ $channels['contact_whatsapp'] }}
                                    </a>
                                </dd>
                            </div>
                        @endif

                        @if ($channels['contact_address'] !== '')
                            <div class="py-3.5 space-y-1.5">
                                <dt class="flex items-center gap-2.5 text-[14px] font-medium text-ink-muted">
                                    <span class="liquid-glass-squircle inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-navy-700" aria-hidden="true">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.686 7-11a7 7 0 10-14 0c0 5.314 7 11 7 11z"/>
                                            <circle cx="12" cy="10" r="2.5"/>
                                        </svg>
                                    </span>
                                    <span>Alamat Instansi</span>
                                </dt>
                                <dd class="pl-[42px] text-[15px] text-ink-700 leading-relaxed">
                                    {{ $channels['contact_address'] }}
                                </dd>
                            </div>
                        @endif
                    </dl>

                    @if ($channels['footer_disclaimer'] !== '')
                        <div class="pt-4 border-t border-navy-900/[0.08]">
                            <p class="text-[14px] leading-relaxed text-ink-muted">
                                {{ $channels['footer_disclaimer'] }}
                            </p>
                        </div>
                    @endif
                    </div>
                </div>

                {{-- Kolom Kanan: Jelajahi Bagian Portal (/galeri, /instagram, /video) --}}
                <div class="lg:col-span-6 space-y-4">
                    <div data-reveal-item class="space-y-1.5">
                        <p class="inline-flex items-center gap-2.5 text-[13px] font-medium text-gold-dark">
                            <span class="w-5 h-px bg-gold shrink-0" aria-hidden="true"></span>
                            <span>Akses Cepat Arsip</span>
                        </p>
                        <h2 class="font-editorial text-[24px] sm:text-[28px] leading-[1.2] font-normal text-navy-900">
                            Jelajahi Dokumentasi Portal
                        </h2>
                    </div>

                    <div class="space-y-3.5">
                        @foreach ($exploreLinks as $link)
                            <div data-reveal-item style="--reveal-delay: {{ $loop->index * 70 }}ms">
                                <a
                                    href="{{ $link['href'] }}"
                                    class="editorial-card liquid-glass-card group flex items-center justify-between gap-4 rounded-2xl p-5 sm:p-6"
                                >
                                <div class="min-w-0 space-y-1">
                                    <span class="block text-[12px] font-medium text-gold-dark">
                                        {{ $link['eyebrow'] }}
                                    </span>
                                    <h3 class="font-editorial text-[20px] leading-snug font-normal text-navy-900 group-hover:text-navy-700">
                                        {{ $link['title'] }}
                                    </h3>
                                    @if ($link['description'] !== '')
                                        <p class="text-[14px] text-ink-muted leading-relaxed line-clamp-2">
                                            {{ $link['description'] }}
                                        </p>
                                    @endif
                                </div>

                                <span
                                    aria-hidden="true"
                                    class="liquid-glass-squircle shrink-0 inline-flex h-11 w-11 items-center justify-center rounded-full text-navy-900 group-hover:bg-navy group-hover:text-white transition-colors duration-200"
                                >
                                    <svg class="editorial-arrow h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
