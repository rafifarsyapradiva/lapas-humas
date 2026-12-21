@extends('layouts.public')

@section('title', 'Halaman Tidak Ditemukan | ' . site_setting('site_name', 'LPP Semarang'))
@section('meta_description', 'Halaman atau arsip dokumentasi yang Anda cari tidak tersedia atau telah dipindahkan.')
@section('robots', 'noindex, nofollow')

@section('content')
    <section
        aria-labelledby="error-404-heading"
        class="public-hero-band py-16 sm:py-24 lg:py-28"
    >
        <div class="editorial-wrap">
            <div class="liquid-glass-panel ios-bevel-ring max-w-2xl rounded-3xl p-8 sm:p-10 lg:p-12">
            <div class="relative z-10 space-y-6">
                <p class="inline-flex items-center gap-3 text-[13px] font-medium text-gold-dark tracking-wide">
                    <span class="w-8 h-px bg-gold shrink-0" aria-hidden="true"></span>
                    <span class="tabular-nums">Galat 404</span>
                </p>

                <h1
                    id="error-404-heading"
                    class="font-editorial text-[clamp(2.25rem,3.6vw+1rem,3.5rem)] leading-[1.1] font-normal text-navy-900"
                >
                    Halaman tidak ditemukan
                </h1>

                <p class="text-[17px] leading-[1.7] text-ink-700 editorial-measure">
                    Tautan dokumentasi yang Anda buka mungkin telah diubah, sedang berada dalam kurasi internal, atau alamat URL-nya tidak tepat. Anda dapat kembali ke beranda atau menelusuri arsip foto kegiatan yang tersedia untuk publik.
                </p>

                <div class="pt-2 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3">
                    <x-button variant="primary" size="lg" :href="route('home')" class="w-full sm:w-auto">
                        <span>Kembali ke Beranda</span>
                        <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                        </svg>
                    </x-button>

                    <x-button variant="outline" size="lg" :href="route('gallery.index')" class="w-full sm:w-auto">
                        <span>Jelajahi Arsip Galeri</span>
                    </x-button>
                </div>
            </div>
            </div>
        </div>
    </section>
@endsection
