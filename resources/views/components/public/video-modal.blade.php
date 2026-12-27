{{--
    Modal Pemutar Video Cinema Facade Player aksesibel (WAI-ARIA Dialog + Focus Trap, 0 <iframe> di HTML awal).
    Harus berada di dalam scope Alpine `editorialVideoGallery`.
--}}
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
    class="fixed inset-0 z-[60] flex items-center justify-center p-3 sm:p-6 bg-navy-950/75 backdrop-blur-md"
    @click.self="closeModal()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="video-modal-title"
    data-surface="dark"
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
        class="liquid-glass-modal-dark ios-bevel-ring w-full max-w-4xl max-h-[90svh] flex flex-col rounded-[24px] sm:rounded-[28px] text-white overflow-hidden"
    >
        {{-- Header Modal --}}
        <div class="shrink-0 flex items-start justify-between gap-4 px-5 sm:px-6 py-4 border-b border-white/12 bg-white/[0.05]">
            <div class="min-w-0 space-y-1.5">
                <div
                    x-show="activeVideo?.category_label || activeVideo?.release_date"
                    class="flex flex-wrap items-center gap-2 text-[12.5px] text-white/75"
                >
                    <span
                        x-show="activeVideo?.category_label"
                        x-text="activeVideo?.category_label"
                        class="inline-flex items-center rounded-full bg-white/12 border border-white/15 px-2.5 py-0.5 text-[12px] font-medium text-gold-light"
                    ></span>
                    <span
                        x-show="activeVideo?.category_label && activeVideo?.release_date"
                        aria-hidden="true"
                        class="text-white/40"
                    >&middot;</span>
                    <time
                        x-show="activeVideo?.release_date"
                        x-text="activeVideo?.release_date"
                        class="text-white/75"
                    ></time>
                </div>

                <h3
                    id="video-modal-title"
                    class="font-editorial text-lg sm:text-2xl font-normal text-white leading-snug line-clamp-2"
                    x-text="activeVideo?.title || ''"
                ></h3>
            </div>

            <button
                x-ref="closeVideoModal"
                type="button"
                @click="closeModal()"
                aria-label="Tutup pemutar video"
                class="liquid-glass-dark-pill shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-full text-white hover:scale-105 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-light cursor-pointer"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>

        {{-- Body Modal: 2-Kolom untuk Video Portrait/Instagram, Bertumpuk untuk Widescreen 16:9 --}}
        <div
            :class="isSplitLayout
                ? 'flex-1 min-h-0 overflow-y-auto lg:overflow-hidden grid grid-cols-1 lg:grid-cols-12'
                : 'flex-1 min-h-0 overflow-y-auto flex flex-col'"
        >
            {{-- Panggung Pemutar Video --}}
            <div
                :class="isSplitLayout
                    ? (activeVideo?.video_file_url
                        ? 'lg:col-span-6 bg-black flex items-center justify-center p-3 sm:p-4 lg:p-5 border-b lg:border-b-0 lg:border-r border-white/10 min-h-0 overflow-hidden'
                        : 'lg:col-span-6 bg-navy-950/60 p-4 sm:p-5 border-b lg:border-b-0 lg:border-r border-white/10 flex flex-col items-center min-h-0 lg:overflow-y-auto')
                    : 'aspect-video bg-black w-full shrink-0 relative overflow-hidden'"
            >
                <div
                    x-ref="modalPlayerHost"
                    :class="isSplitLayout
                        ? (activeVideo?.video_file_url
                            ? 'w-full h-[50svh] sm:h-[54svh] lg:h-[min(600px,calc(90svh-148px))] flex items-center justify-center overflow-hidden rounded-xl bg-black'
                            : 'my-auto w-full max-w-[350px] mx-auto rounded-2xl overflow-hidden border border-white/15 bg-white shadow-lg')
                        : 'absolute inset-0 h-full w-full flex items-center justify-center bg-black'"
                ></div>
            </div>

            {{-- Panel Keterangan Video, Hashtag & Tautan Instagram --}}
            <div
                x-show="isSplitLayout || captionData.paragraphs.length > 0 || captionData.hashtags.length > 0 || (activeVideo?.provider === 'instagram' && activeVideo?.external_url)"
                :class="isSplitLayout
                    ? 'lg:col-span-6 flex flex-col justify-between min-h-0 bg-white/[0.025]'
                    : 'shrink-0 flex flex-col border-t border-white/10 bg-white/[0.025]'"
            >
                <div
                    :class="isSplitLayout ? 'flex-1 min-h-0 lg:overflow-y-auto p-5 sm:p-6 space-y-4' : 'p-5 sm:p-6 space-y-4'"
                >
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/10">
                        <span class="text-[13px] font-medium tracking-wide text-gold-light">
                            Keterangan Video
                        </span>
                        <span
                            x-show="activeVideo?.provider_label"
                            x-text="activeVideo?.provider_label"
                            class="inline-flex items-center rounded-full bg-white/10 border border-white/14 px-2.5 py-0.5 text-[12px] font-medium text-white/85"
                        ></span>
                    </div>

                    <div
                        x-show="captionData.paragraphs.length > 0"
                        :class="isSplitLayout ? 'space-y-3' : 'space-y-3 max-w-3xl'"
                    >
                        <template x-for="(paragraph, pIdx) in captionData.paragraphs" :key="pIdx">
                            <p
                                x-text="paragraph"
                                class="text-[14.5px] sm:text-[15px] leading-[1.75] text-white/90 whitespace-pre-line"
                            ></p>
                        </template>
                    </div>

                    <p
                        x-show="captionData.paragraphs.length === 0 && captionData.hashtags.length === 0"
                        class="text-[14px] italic leading-relaxed text-white/65"
                    >
                        Karya video terkurasi dari kanal resmi Lapas Perempuan Kelas IIA Semarang.
                    </p>

                    <div
                        x-show="captionData.hashtags.length > 0"
                        class="pt-3 border-t border-white/10 flex flex-wrap gap-1.5"
                    >
                        <template x-for="(tag, tIdx) in captionData.hashtags" :key="tIdx">
                            <span
                                x-text="tag"
                                class="inline-flex items-center rounded-full bg-white/[0.08] border border-white/14 px-2.5 py-1 text-[12.5px] font-medium text-gold-light"
                            ></span>
                        </template>
                    </div>
                </div>

                <div
                    x-show="activeVideo?.provider === 'instagram' && activeVideo?.external_url"
                    x-cloak
                    class="shrink-0 px-5 sm:px-6 py-4 border-t border-white/10 bg-white/[0.04] flex flex-col gap-3"
                    :class="isSplitLayout ? '' : 'sm:flex-row sm:items-center sm:justify-between'"
                >
                    <p
                        class="text-[12.5px] sm:text-[13px] text-white/75 leading-relaxed"
                        x-text="activeVideo?.video_file_url ? 'Kunjungi unggahan asli untuk melihat komentar & interaksi di Instagram.' : 'Embed Instagram dapat dibatasi kebijakan Meta/privasi browser. Gunakan tautan langsung bila pemutar tidak tampil.'"
                    ></p>
                    <a
                        :href="activeVideo?.external_url || '#'"
                        target="_blank"
                        rel="noopener noreferrer"
                        :class="isSplitLayout ? 'w-full' : 'shrink-0'"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-full bg-white/14 border border-white/25 text-white text-[13.5px] font-medium hover:bg-white/24 transition-colors duration-150"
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
