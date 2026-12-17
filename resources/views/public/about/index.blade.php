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

@section('content')
    {{-- =========================================================================
         EDITORIAL HEADER HALAMAN TENTANG WEBSITE & CATATAN PUBLIKASI
         ========================================================================= --}}
    <section
        data-enter
        aria-labelledby="about-page-heading"
        class="bg-warm-paper border-b border-hairline"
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
        class="bg-surface py-12 sm:py-16 lg:py-20"
    >
        <div class="editorial-wrap">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                {{-- Kolom Kiri: Narasi Lengkap & Kredit Pengelola --}}
                <div class="lg:col-span-7 space-y-6">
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
                        <aside
                            aria-labelledby="about-publication-notice-heading"
                            class="rounded-lg border border-navy-100 border-l-4 border-l-navy bg-navy-50/75 p-6 sm:p-7 space-y-3"
                        >
                            <div class="flex items-center gap-2.5 text-navy-900">
                                <svg class="h-5 w-5 shrink-0 text-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                                </svg>
                                <h3 id="about-publication-notice-heading" class="text-[16px] font-semibold text-navy-900">
                                    Catatan Resmi &amp; Etika Publikasi
                                </h3>
                            </div>
                            <p class="text-[15px] leading-relaxed text-ink-700">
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
                                fetchpriority="high"
                                decoding="async"
                                class="h-full w-full object-cover"
                            >
                        </div>
                    @elseif ($about['publication_notice'] !== '')
                        <aside
                            aria-labelledby="about-publication-notice-heading"
                            class="rounded-lg border border-navy-100 border-l-4 border-l-navy bg-navy-50/75 p-6 sm:p-7 space-y-3"
                        >
                            <div class="flex items-center gap-2.5 text-navy-900">
                                <svg class="h-5 w-5 shrink-0 text-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                                </svg>
                                <h3 id="about-publication-notice-heading" class="text-[16px] font-semibold text-navy-900">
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
        class="bg-warm-paper py-14 sm:py-16 lg:py-20"
    >
        <div class="editorial-wrap">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                {{-- Kolom Kiri: Kanal Resmi & Kontak Pengelola (100% dari site_settings) --}}
                <div class="lg:col-span-6 rounded-lg border border-hairline bg-surface p-6 sm:p-8 space-y-6">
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

                    <dl class="divide-y divide-hairline text-[15px]">
                        <div class="py-3.5 first:pt-0 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                            <dt class="text-[14px] font-medium text-ink-muted">Instagram Resmi</dt>
                            <dd>
                                <a
                                    href="{{ $channels['instagram_profile_href'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="editorial-link inline-flex items-center gap-2 font-medium text-navy-900 hover:text-navy-700"
                                >
                                    <svg class="h-4 w-4 shrink-0 text-gold-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                                        <circle cx="12" cy="12" r="4"/>
                                        <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                    </svg>
                                    <span>{{ $channels['instagram_handle'] }}</span>
                                </a>
                            </dd>
                        </div>

                        @if ($channels['contact_email'] !== '')
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                                <dt class="text-[14px] font-medium text-ink-muted">Email</dt>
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
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                                <dt class="text-[14px] font-medium text-ink-muted">WhatsApp</dt>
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
                            <div class="py-3.5 space-y-1">
                                <dt class="text-[14px] font-medium text-ink-muted">Alamat Instansi</dt>
                                <dd class="text-[15px] text-ink-700 leading-relaxed">
                                    {{ $channels['contact_address'] }}
                                </dd>
                            </div>
                        @endif
                    </dl>

                    @if ($channels['footer_disclaimer'] !== '')
                        <div class="pt-4 border-t border-hairline">
                            <p class="text-[14px] leading-relaxed text-ink-muted">
                                {{ $channels['footer_disclaimer'] }}
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Kolom Kanan: Jelajahi Bagian Portal (/galeri, /instagram, /video) --}}
                <div class="lg:col-span-6 space-y-4">
                    <div class="space-y-1.5">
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
                            <a
                                href="{{ $link['href'] }}"
                                class="editorial-card group flex items-center justify-between gap-4 rounded-lg border border-hairline bg-surface p-5 sm:p-6 hover:border-border-strong"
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
                                    class="shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-md border border-hairline bg-warm-paper text-navy-900 group-hover:bg-navy group-hover:text-white group-hover:border-navy transition-colors duration-150"
                                >
                                    <svg class="editorial-arrow h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
