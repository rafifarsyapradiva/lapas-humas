{{--
    Modal Pratinjau & Embed On-Demand Highlight Instagram (FR-08 — WAI-ARIA Dialog, 0 <iframe> di HTML awal).
    Menggunakan tata letak & estetika Frosted White Liquid Glass yang seragam dengan Modal Pemutar Video.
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
    class="fixed inset-0 z-[100] flex items-center justify-center p-2 sm:p-4 md:p-5 bg-navy-950/45 backdrop-blur-md overscroll-contain"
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
        class="editorial-modal-dialog editorial-modal-dialog--split liquid-glass-modal-light ios-bevel-ring flex flex-col rounded-[22px] sm:rounded-[26px] text-ink-900 overflow-hidden overscroll-contain"
    >
        {{-- Modal Header (Frosted White Liquid Glass — Seragam dengan Modal Video) --}}
        <div class="editorial-modal-header shrink-0 flex items-center justify-between gap-3 sm:gap-4 px-3.5 sm:px-5 py-2.5 sm:py-3.5 border-b border-navy-900/10 bg-white/35">
            <div class="min-w-0 flex items-center gap-2.5 sm:gap-3.5">
                <span class="shrink-0 inline-flex items-center justify-center rounded-xl bg-white/75 border border-navy-900/10 px-1.5 sm:px-2 py-1 shadow-[0_4px_12px_-6px_rgba(15,36,62,0.16)]">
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
                        class="editorial-nav-logo h-8 sm:h-10 w-auto max-w-[96px] sm:max-w-[130px] object-contain"
                    >
                </span>

                <div class="min-w-0 space-y-0.5 sm:space-y-1">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11.5px] sm:text-[12px] text-ink-muted">
                        <span
                            class="inline-flex items-center rounded-full bg-navy-50 border border-navy-900/20 px-2.5 py-0.5 text-[11px] sm:text-[11.5px] font-semibold text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]"
                            x-text="activeItem?.post_type_label || 'Post'"
                        ></span>
                        <span
                            x-show="activeItem?.formatted_posted_at"
                            aria-hidden="true"
                            class="text-ink-muted/60"
                        >&middot;</span>
                        <time
                            x-show="activeItem?.formatted_posted_at"
                            :datetime="activeItem?.posted_at_iso || ''"
                            x-text="activeItem?.formatted_posted_at || ''"
                            class="text-ink-muted"
                        ></time>
                    </div>

                    <h3
                        id="instagram-modal-title"
                        class="font-editorial text-[16px] sm:text-[20px] font-normal text-navy-900 leading-snug truncate"
                    >
                        {{ $handle }}
                    </h3>
                </div>
            </div>

            <button
                x-ref="closeInstagramModal"
                type="button"
                @click="closeModal()"
                aria-label="Tutup pratinjau unggahan Instagram"
                class="liquid-glass-squircle relative z-10 shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-full text-navy-900 hover:scale-105 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy cursor-pointer"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>

        {{-- Modal Body (2 Kolom Kiri-Kanan pada Tablet/Desktop & Mobile Landscape, Stack Halus di Mobile Portrait) --}}
        <div class="editorial-modal-split-body editorial-modal-scroll">
            {{-- Kolom Kiri: Stage Pratinjau Foto Lokal vs Embed Instagram On-Demand --}}
            <div class="editorial-modal-pane--media bg-navy-900/[0.035] flex flex-col items-center justify-center gap-2.5 sm:gap-3 p-3 sm:p-4 overflow-hidden">
                {{-- Mode 1: Pratinjau Foto Lokal WebP (Instan & Tidak Pernah Blank) --}}
                <div
                    x-show="mode === 'preview'"
                    class="editorial-modal-media-box rounded-2xl"
                >
                    <template x-if="activeItem && activeItem.thumbnail_url">
                        <img
                            :src="activeItem.thumbnail_url"
                            :alt="activeItem.alt"
                            width="720"
                            height="900"
                            decoding="async"
                            class="editorial-modal-media-el rounded-xl object-contain border border-white/80 shadow-[0_14px_32px_-14px_rgba(15,36,62,0.26)]"
                        >
                    </template>
                    <template x-if="activeItem && !activeItem.thumbnail_url">
                        <div class="flex flex-col items-center justify-center gap-2 p-6 text-center text-ink-muted">
                            <svg class="h-10 w-10 text-navy-700/50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                <circle cx="12" cy="12" r="4"/>
                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                            </svg>
                            <span class="text-[13px]">Pratinjau foto tidak tersedia.</span>
                        </div>
                    </template>
                </div>

                {{-- Mode 2: Embed Instagram On-Demand --}}
                <div
                    x-show="mode === 'embed'"
                    x-cloak
                    class="editorial-modal-embed-box flex items-center justify-center overflow-hidden"
                >
                    <div class="relative w-full h-full rounded-2xl border border-navy-900/10 bg-white overflow-y-auto editorial-modal-scroll shadow-[0_12px_28px_-14px_rgba(15,36,62,0.20)]">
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
                            class="instagram-media m-0 w-full h-full min-h-[340px] sm:min-h-[420px]"
                            :data-instgrm-permalink="activeItem?.post_url || ''"
                            data-instgrm-version="14"
                        >
                            <div x-ref="instagramEmbedHost" class="w-full h-full min-h-[340px] sm:min-h-[420px]"></div>
                        </blockquote>
                    </div>
                </div>

                {{-- Saklar Mode Pratinjau / Embed Instagram --}}
                <div
                    x-show="activeItem?.embed_iframe_url"
                    class="liquid-glass-pill-idle shrink-0 inline-flex flex-nowrap items-center rounded-full p-1 gap-1 whitespace-nowrap"
                    role="group"
                    aria-label="Mode tampilan pratinjau Instagram"
                >
                    <button
                        type="button"
                        @click="switchMode('preview')"
                        :aria-pressed="(mode === 'preview').toString()"
                        :class="mode === 'preview' ? 'liquid-glass-pill-active text-white' : 'text-ink-700 hover:text-navy-900'"
                        class="min-h-[36px] px-3.5 sm:px-4 rounded-full text-[13px] font-medium whitespace-nowrap shrink-0 transition-colors duration-150 cursor-pointer"
                    >
                        Pratinjau
                    </button>
                    <button
                        type="button"
                        @click="switchMode('embed')"
                        :aria-pressed="(mode === 'embed').toString()"
                        :class="mode === 'embed' ? 'liquid-glass-pill-active text-white' : 'text-ink-700 hover:text-navy-900'"
                        class="min-h-[36px] px-3.5 sm:px-4 rounded-full text-[13px] font-medium whitespace-nowrap shrink-0 transition-colors duration-150 cursor-pointer"
                    >
                        Instagram
                    </button>
                </div>
            </div>

            {{-- Kolom Kanan: Caption Lengkap, Hashtag Pil & CTA Fallback Langsung ke Instagram --}}
            <div class="editorial-modal-pane--info flex flex-col justify-between bg-white/20">
                <div class="editorial-modal-pane-scroll p-4 sm:p-5 space-y-3.5 editorial-modal-scroll">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-navy-900/10">
                        <span class="text-[13px] font-medium tracking-wide text-gold-dark">
                            Keterangan Unggahan
                        </span>
                        <span
                            class="inline-flex items-center rounded-full bg-navy-50 border border-navy-900/20 px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.9)] shrink-0"
                            x-text="activeItem?.post_type_label || 'Post'"
                        ></span>
                    </div>

                    <div
                        x-show="captionData.paragraphs.length > 0"
                        class="space-y-3"
                    >
                        <template x-for="(paragraph, pIdx) in captionData.paragraphs" :key="pIdx">
                            <p
                                x-text="paragraph"
                                class="text-[14px] sm:text-[15px] leading-[1.75] text-ink-700 whitespace-pre-line break-words"
                            ></p>
                        </template>
                    </div>

                    <p
                        x-show="captionData.paragraphs.length === 0 && captionData.mentions.length === 0 && captionData.hashtags.length === 0"
                        class="text-[14px] italic leading-relaxed text-ink-muted"
                    >
                        Unggahan terkurasi dari kanal resmi {{ $handle }}. Buka tautan di bawah untuk melihat detail unggahan asli di Instagram.
                    </p>

                    <div
                        x-show="captionData.mentions.length > 0"
                        class="pt-3 border-t border-navy-900/10 space-y-2"
                    >
                        <p class="text-[11.5px] font-semibold uppercase tracking-[0.06em] text-ink-muted">
                            Akun Terkait
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(mention, mIdx) in captionData.mentions" :key="mIdx">
                                <span
                                    x-text="mention"
                                    class="inline-flex items-center rounded-full bg-white/75 border border-navy-900/10 px-2.5 py-1 text-[12px] font-medium text-navy-800 break-all"
                                ></span>
                            </template>
                        </div>
                    </div>

                    <div
                        x-show="captionData.hashtags.length > 0"
                        class="rounded-2xl bg-navy-900/[0.035] border border-navy-900/[0.08] p-3.5 space-y-2"
                    >
                        <p class="text-[11.5px] font-semibold uppercase tracking-[0.06em] text-gold-dark">
                            Tagar
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(tag, tIdx) in captionData.hashtags" :key="tIdx">
                                <span
                                    x-text="tag"
                                    class="inline-flex items-center rounded-full bg-white/80 border border-navy-900/10 px-2.5 py-1 text-[12px] sm:text-[12.5px] font-medium text-navy-800 shadow-[0_1px_2px_rgba(15,36,62,0.04)] break-all"
                                ></span>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="shrink-0 px-4 sm:px-5 py-3 sm:py-3.5 border-t border-navy-900/10 bg-white/30 space-y-2">
                    <p
                        x-show="mode === 'preview'"
                        class="text-[12.5px] sm:text-[13px] text-ink-muted leading-relaxed"
                    >
                        Kunjungi unggahan asli untuk melihat komentar &amp; interaksi di Instagram.
                    </p>

                    <p
                        x-show="mode === 'embed' && !embedFailed"
                        x-cloak
                        class="text-[12.5px] sm:text-[13px] text-ink-muted leading-relaxed"
                    >
                        Embed pihak ketiga dapat diblokir fitur privasi browser. Gunakan tombol <strong>Buka Langsung di Instagram</strong> apabila pemutar tidak tampil.
                    </p>

                    <p
                        x-show="mode === 'embed' && embedFailed"
                        x-cloak
                        class="text-[12.5px] sm:text-[13px] text-amber-700 leading-relaxed"
                    >
                        Embed Instagram tidak dapat dimuat di browser ini. Anda tetap dapat melihat unggahan lengkap melalui tombol <strong>Buka Langsung di Instagram</strong> atau kembali ke <strong>Pratinjau</strong>.
                    </p>

                    <a
                        :href="activeItem?.track_url || '#'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="liquid-glass-pill-active btn-editorial w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-full text-white text-[13.5px] font-medium hover:brightness-110"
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
                        class="liquid-glass-pill-idle btn-editorial w-full inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 rounded-full text-navy-900 text-[13px] font-medium cursor-pointer"
                    >
                        <span>Tampilan Instagram</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
</template>
