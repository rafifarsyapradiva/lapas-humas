{{--
    Modal Pratinjau & Embed On-Demand Highlight Instagram (FR-08 — WAI-ARIA Dialog, 0 <iframe> di HTML awal).
    Harus berada di dalam scope Alpine `editorialInstagramShowcase`.
--}}
@props([
    'handle' => '@lapasperempuansemarang',
])

@php
    $siteName = trim((string) site_setting('site_name', 'Portal Dokumentasi Lapas Perempuan Semarang'));
    if ($siteName === '') {
        $siteName = 'Portal Dokumentasi Lapas Perempuan Semarang';
    }
    $publicLogoUrl = public_logo_url();
    $publicLogoSrcset = public_logo_srcset();
@endphp

<template x-teleport="body">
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
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-navy-950/65 backdrop-blur-md"
>
    <div
        x-ref="instagramDialog"
        x-show="modalOpen"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0 scale-[0.97] translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-[0.98] translate-y-1"
        class="liquid-glass-modal-light ios-bevel-ring w-full max-w-4xl max-h-[90svh] flex flex-col rounded-[28px] text-ink-900 overflow-hidden"
    >
        {{-- Modal Header (iOS 26/27 Liquid Glass) --}}
        <div class="shrink-0 flex items-center justify-between gap-4 px-5 py-4 border-b border-navy-900/10 bg-white/55">
            <div class="min-w-0 flex items-center gap-3">
                <span class="shrink-0 inline-flex items-center justify-center rounded-xl px-1 py-0.5">
                    <img
                        src="{{ $publicLogoUrl }}"
                        @if ($publicLogoSrcset !== null)
                            srcset="{{ $publicLogoSrcset }}"
                            sizes="80px"
                        @endif
                        alt="Logo {{ $siteName }}"
                        width="75"
                        height="44"
                        decoding="async"
                        class="editorial-nav-logo h-10 sm:h-11 w-auto max-w-[140px] object-contain"
                    >
                </span>
                <div class="min-w-0">
                    <h3 id="instagram-modal-title" class="font-editorial text-lg sm:text-xl font-medium text-navy-900 truncate">
                        {{ $handle }}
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
                class="liquid-glass-squircle shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-full text-navy-900 hover:scale-105 active:scale-95 transition-transform duration-150 cursor-pointer"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>

        {{-- Modal Body (2 Kolom Desktop: Visual/Embed di Kiri + Caption Utuh & Fallback di Kanan) --}}
        <div class="flex-1 overflow-y-auto grid grid-cols-1 lg:grid-cols-12">
            {{-- Kolom Kiri: Pratinjau Foto Lokal vs Embed Instagram On-Demand --}}
            <div class="lg:col-span-6 bg-navy-900/[0.025] border-b lg:border-b-0 lg:border-r border-navy-900/10 p-4 sm:p-5 flex flex-col gap-3.5">
                <div
                    x-show="activeItem?.embed_iframe_url"
                    class="liquid-glass-pill-idle inline-flex rounded-full p-1 self-start gap-1"
                    role="group"
                    aria-label="Mode tampilan pratinjau Instagram"
                >
                    <button
                        type="button"
                        @click="switchMode('preview')"
                        :aria-pressed="(mode === 'preview').toString()"
                        :class="mode === 'preview' ? 'liquid-glass-pill-active text-white' : 'text-ink-700 hover:text-navy-900'"
                        class="min-h-[38px] px-4 rounded-full text-[13px] font-medium transition-[background-color,color,box-shadow] duration-200 cursor-pointer"
                    >
                        Pratinjau
                    </button>
                    <button
                        type="button"
                        @click="switchMode('embed')"
                        :aria-pressed="(mode === 'embed').toString()"
                        :class="mode === 'embed' ? 'liquid-glass-pill-active text-white' : 'text-ink-700 hover:text-navy-900'"
                        class="min-h-[38px] px-4 rounded-full text-[13px] font-medium transition-[background-color,color,box-shadow] duration-200 cursor-pointer"
                    >
                        Instagram
                    </button>
                </div>

                {{-- Mode 1: Pratinjau Foto Lokal WebP (Instan & Tidak Pernah Blank) --}}
                <div
                    x-show="mode === 'preview'"
                    class="aspect-instagram w-full rounded-2xl overflow-hidden border border-white/70 shadow-[0_12px_28px_-14px_rgba(15,36,62,0.28)] bg-warm-paper"
                >
                    <template x-if="activeItem && activeItem.thumbnail_url">
                        <img
                            :src="activeItem.thumbnail_url"
                            :alt="activeItem.alt"
                            width="720"
                            height="900"
                            decoding="async"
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
                    <div class="relative min-h-[440px] w-full rounded-2xl border border-white/75 bg-white/80 overflow-hidden shadow-[0_10px_26px_-14px_rgba(15,36,62,0.22)]">
                        <div
                            x-show="embedLoading"
                            class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-2.5 bg-white/95 p-6 text-center text-[14px] text-ink-muted"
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
                        :class="embedFailed ? 'border-warning-border bg-warning-soft/90 text-warning' : 'border-white/75 bg-white/60 text-ink-muted'"
                        class="rounded-2xl border px-3.5 py-2.5 text-[13px] leading-relaxed"
                    >
                        <span x-show="!embedFailed">
                            Embed pihak ketiga dapat diblokir oleh fitur privasi browser atau ekstensi pemblokir pelacak. Gunakan tombol <strong>Buka Langsung di Instagram</strong> apabila pratinjau tidak muncul.
                        </span>
                        <span x-show="embedFailed" x-cloak>
                            Embed Instagram tidak dapat dimuat di browser ini. Anda tetap dapat melihat unggahan lengkap melalui tombol <strong>Buka Langsung di Instagram</strong> atau kembali ke <strong>Pratinjau</strong>.
                        </span>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Caption Lengkap & CTA Fallback Langsung ke Instagram --}}
            <div class="lg:col-span-6 p-5 sm:p-6 flex flex-col justify-between gap-6 bg-white/40">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-navy-900/10">
                        <span class="text-[13px] font-medium text-gold-dark">Keterangan Unggahan</span>
                        <span class="liquid-glass-tag inline-flex items-center rounded-full px-2.5 py-0.5 text-[12px] font-medium text-navy-800" x-text="activeItem?.post_type_label || 'Post'"></span>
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
                        Unggahan terkurasi dari kanal resmi {{ $handle }}. Buka tautan di bawah untuk melihat detail unggahan asli di Instagram.
                    </p>
                </div>

                <div class="pt-4 border-t border-navy-900/10 space-y-3">
                    <a
                        :href="activeItem?.track_url || '#'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="liquid-glass-pill-active btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[48px] px-5 py-2.5 rounded-full text-white text-[15px] font-medium hover:brightness-110"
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
                        class="liquid-glass-pill-idle btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-navy-900 text-[14px] font-medium cursor-pointer"
                    >
                        <span>Tampilan Instagram</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
</template>
