{{--
    Modal Pemutar Video Cinema Facade Player aksesibel (WAI-ARIA Dialog + Focus Trap, 0 <iframe> di HTML awal).
    Harus berada di dalam scope Alpine `editorialVideoGallery`.
--}}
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
    class="fixed inset-0 z-[100] flex items-center justify-center p-2 sm:p-4 md:p-5 bg-navy-950/45 backdrop-blur-md overscroll-contain"
    @click.self="closeModal()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="video-modal-title"
>
    <div
        x-ref="videoDialog"
        x-show="modalOpen"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0 scale-[0.97] translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-[0.98] translate-y-1"
        class="editorial-modal-dialog editorial-modal-dialog--split liquid-glass-modal-light ios-bevel-ring flex flex-col rounded-[22px] sm:rounded-[26px] text-ink-900 overflow-hidden overscroll-contain"
    >
        {{-- Header Modal (Frosted White Liquid Glass) --}}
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
                    <div
                        x-show="activeVideo?.category_label || activeVideo?.release_date"
                        class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11.5px] sm:text-[12px] text-ink-muted"
                    >
                        <span
                            x-show="activeVideo?.category_label"
                            x-text="activeVideo?.category_label"
                            class="inline-flex items-center rounded-full bg-navy-50 border border-navy-900/20 px-2.5 py-0.5 text-[11px] sm:text-[11.5px] font-semibold text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]"
                        ></span>
                        <span
                            x-show="activeVideo?.category_label && activeVideo?.release_date"
                            aria-hidden="true"
                            class="text-ink-muted/60"
                        >&middot;</span>
                        <time
                            x-show="activeVideo?.release_date"
                            x-text="activeVideo?.release_date"
                            class="text-ink-muted"
                        ></time>
                    </div>

                    <h3
                        id="video-modal-title"
                        class="font-editorial text-[16px] sm:text-[20px] font-normal text-navy-900 leading-snug line-clamp-2 break-words"
                        x-text="activeVideo?.title || ''"
                    ></h3>
                </div>
            </div>

            <button
                x-ref="closeVideoModal"
                type="button"
                @click="closeModal()"
                aria-label="Tutup pemutar video"
                class="liquid-glass-squircle shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-full text-navy-900 hover:scale-105 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy cursor-pointer"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>

        {{-- Body Modal: 2-Kolom mulai Tablet/Desktop (>=768px), Scroll Halus di Mobile (<768px) --}}
        <div class="editorial-modal-split-body editorial-modal-scroll">
            {{-- Kolom Kiri: Panggung Pemutar Video --}}
            <div
                :class="isWidescreenMedia
                    ? 'editorial-modal-pane--media-wide bg-navy-950 flex flex-col items-center justify-center p-2.5 sm:p-4 overflow-hidden'
                    : 'editorial-modal-pane--media bg-navy-900/[0.035] flex flex-col items-center justify-center p-3 sm:p-4 overflow-hidden'"
            >
                <div
                    x-ref="modalPlayerHost"
                    :class="isWidescreenMedia
                        ? 'editorial-modal-widescreen-box rounded-xl overflow-hidden bg-black shadow-[0_14px_32px_-14px_rgba(0,0,0,0.45)]'
                        : (activeVideo?.video_file_url
                            ? 'editorial-modal-media-box rounded-2xl'
                            : 'editorial-modal-embed-box mx-auto rounded-2xl overflow-y-auto editorial-modal-scroll border border-navy-900/10 bg-white shadow-[0_12px_28px_-14px_rgba(15,36,62,0.22)]')"
                ></div>
            </div>

            {{-- Kolom Kanan: Panel Keterangan Video, Hashtag & Tautan Instagram --}}
            <div
                :class="isWidescreenMedia ? 'editorial-modal-pane--info-narrow' : 'editorial-modal-pane--info'"
                class="flex flex-col justify-between bg-white/20"
            >
                <div class="editorial-modal-pane-scroll p-4 sm:p-5 space-y-3.5 editorial-modal-scroll">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-navy-900/10">
                        <span class="text-[13px] font-medium tracking-wide text-gold-dark">
                            Keterangan Video
                        </span>
                        <span
                            x-show="activeVideo?.provider_label"
                            x-text="activeVideo?.provider_label"
                            class="inline-flex items-center rounded-full bg-navy-50 border border-navy-900/20 px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.9)] shrink-0"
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
                        Karya video terkurasi dari kanal resmi Lapas Perempuan Kelas IIA Semarang.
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

                <div
                    x-show="activeVideo?.provider === 'instagram' && activeVideo?.external_url"
                    x-cloak
                    class="shrink-0 px-4 sm:px-5 py-3 sm:py-3.5 border-t border-navy-900/10 bg-white/30 flex flex-col gap-2"
                >
                    <p
                        class="text-[12.5px] sm:text-[13px] text-ink-muted leading-relaxed"
                        x-text="activeVideo?.video_file_url ? 'Kunjungi unggahan asli untuk melihat komentar & interaksi di Instagram.' : 'Embed Instagram dapat dibatasi kebijakan Meta/privasi browser. Gunakan tautan langsung bila pemutar tidak tampil.'"
                    ></p>
                    <a
                        :href="activeVideo?.external_url || '#'"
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
                </div>
            </div>
        </div>
    </div>
</div>
</template>
