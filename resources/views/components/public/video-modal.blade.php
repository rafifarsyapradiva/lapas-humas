{{--
    Modal Pemutar Video Cinema Facade Player aksesibel (WAI-ARIA Dialog + Focus Trap, 0 <iframe> di HTML awal).
    Harus berada di dalam scope Alpine `editorialVideoGallery`.
--}}
<div
    x-show="modalOpen"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-navy-950/70 backdrop-blur-md"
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
        :class="(!activeVideo?.video_file_url && activeVideo?.provider === 'instagram') ? 'max-w-lg' : 'max-w-4xl'"
        class="liquid-glass-modal-dark w-full max-h-[92svh] flex flex-col rounded-lg border border-white/20 bg-navy-950/95 text-white overflow-hidden"
    >
        <div class="shrink-0 flex items-start justify-between gap-4 px-5 py-4 border-b border-white/10">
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

        <div
            :class="activeVideo?.video_file_url
                ? 'bg-black flex items-center justify-center max-h-[74svh]'
                : (activeVideo?.provider === 'instagram'
                    ? 'max-h-[74svh] bg-navy-950 overflow-y-auto p-4 flex justify-center'
                    : 'aspect-video-stage bg-black')"
            class="relative"
        >
            <div
                x-ref="modalPlayerHost"
                :class="activeVideo?.video_file_url
                    ? 'w-full max-h-[74svh] flex items-center justify-center bg-black'
                    : (activeVideo?.provider === 'instagram'
                        ? 'w-full max-w-[350px] mx-auto rounded-md overflow-hidden border border-white/10 bg-white shadow-lg self-start'
                        : 'absolute inset-0 h-full w-full')"
            ></div>
        </div>

        <div
            x-show="activeVideo?.provider === 'instagram' && activeVideo?.external_url"
            x-cloak
            class="shrink-0 px-5 py-3.5 border-t border-white/10 bg-navy-900/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
            <p class="text-[13px] text-white/75 leading-snug" x-text="activeVideo?.video_file_url ? 'Kunjungi unggahan asli untuk melihat komentar & interaksi di Instagram.' : 'Embed Instagram dapat dibatasi kebijakan Meta/privasi browser. Gunakan tautan langsung bila pemutar tidak tampil.'"></p>
            <a
                :href="activeVideo?.external_url || '#'"
                target="_blank"
                rel="noopener noreferrer"
                class="btn-editorial shrink-0 inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-md border border-white/25 bg-navy text-white text-[14px] font-medium hover:bg-navy-800"
            >
                <span>Buka Langsung di Instagram</span>
                <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                </svg>
            </a>
        </div>

        <div
            x-show="activeVideo?.synopsis"
            class="shrink-0 px-5 py-4 border-t border-white/10 bg-navy-900/60"
        >
            <p class="text-[14px] text-white/85 leading-relaxed editorial-measure" x-text="activeVideo?.synopsis || ''"></p>
        </div>
    </div>
</div>
