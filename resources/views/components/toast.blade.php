{{--
    Komponen notifikasi toast mengambang dengan auto-dismiss (Alpine.js).
    Otomatis membaca Laravel session flash (`success`, `error`, `warning`, `info`, `status`)
    serta mendengarkan event browser `window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }))`.
--}}
@props([
    'duration' => 5000,
])

@php
    $flashMap = [
        'success' => 'success',
        'status' => 'success',
        'error' => 'error',
        'warning' => 'warning',
        'info' => 'info',
    ];

    $initialToasts = [];
    foreach ($flashMap as $sessionKey => $toastType) {
        $flashValue = session($sessionKey);
        if (is_string($flashValue) && trim($flashValue) !== '') {
            $initialToasts[] = [
                'type' => $toastType,
                'message' => trim($flashValue),
            ];
        }
    }
@endphp

<div
    x-data="editorialToastStack(@js($initialToasts), {{ (int) $duration }})"
    @toast.window="add($event.detail)"
    aria-live="polite"
    aria-atomic="false"
    class="fixed top-[84px] right-4 sm:right-6 z-[55] w-[calc(100vw-2rem)] max-w-sm space-y-2.5 pointer-events-none"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-cloak
            :role="toast.type === 'error' || toast.type === 'warning' ? 'alert' : 'status'"
            @mouseenter="pause(toast.id)"
            @mouseleave="resume(toast.id)"
            @focusin="pause(toast.id)"
            @focusout="resume(toast.id)"
            class="pointer-events-auto rounded-[18px] border border-white/88 bg-white/80 backdrop-blur-2xl backdrop-saturate-[180%] px-4 py-3.5 shadow-[0_14px_34px_-14px_rgba(15,36,62,0.26),0_0_0_1px_rgba(15,36,62,0.06),inset_0_1.5px_1px_rgba(255,255,255,0.96)] text-ink-900"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1 text-[13.5px] leading-snug">
                    <p
                        x-show="toast.title"
                        x-text="toast.title"
                        class="font-semibold mb-0.5"
                        :class="{
                            'text-emerald-800': toast.type === 'success',
                            'text-red-700': toast.type === 'error',
                            'text-amber-800': toast.type === 'warning',
                            'text-teal-dark': toast.type === 'info',
                        }"
                    ></p>
                    <p x-text="toast.message" class="text-navy-950"></p>
                </div>

                <button
                    type="button"
                    @click="dismiss(toast.id)"
                    aria-label="Tutup notifikasi"
                    class="shrink-0 -mr-1 -mt-0.5 inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-500 hover:text-navy-950 hover:bg-navy-900/5 transition-colors duration-150 cursor-pointer"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
        </div>
    </template>
</div>
