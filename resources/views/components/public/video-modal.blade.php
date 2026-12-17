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
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-navy-950/80"
    @click.self="closeModal()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="video-modal-title"
    data-surface="dark"
>
    <div
        x-ref="videoDialog"
        class="w-full max-w-4xl rounded-lg border border-white/15 bg-navy-950 text-white shadow-2xl overflow-hidden"
    >
        <div class="flex items-start justify-between gap-4 px-5 py-4 border-b border-white/10">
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

        <div class="relative aspect-video-stage bg-black">
            <div x-ref="modalPlayerHost" class="absolute inset-0 h-full w-full"></div>
        </div>

        <div
            x-show="activeVideo?.synopsis"
            class="px-5 py-4 border-t border-white/10 bg-navy-900/60"
        >
            <p class="text-[14px] text-white/85 leading-relaxed editorial-measure" x-text="activeVideo?.synopsis || ''"></p>
        </div>
    </div>
</div>
