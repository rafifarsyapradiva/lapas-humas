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
            :class="{
                'border-success-border border-l-success': toast.type === 'success',
                'border-danger-border border-l-danger': toast.type === 'error',
                'border-warning-border border-l-gold-dark': toast.type === 'warning',
                'border-teal-border border-l-teal': toast.type === 'info',
            }"
            class="pointer-events-auto rounded-md border border-l-[3px] bg-surface p-4 shadow-md text-ink-900"
        >
            <div class="flex items-start gap-3">
                <span
                    class="shrink-0 mt-0.5"
                    :class="{
                        'text-success': toast.type === 'success',
                        'text-danger': toast.type === 'error',
                        'text-warning': toast.type === 'warning',
                        'text-teal': toast.type === 'info',
                    }"
                    aria-hidden="true"
                >
                    <svg x-show="toast.type === 'success'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.25 2.25L15.5 9.5"/>
                    </svg>
                    <svg x-show="toast.type === 'error'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                    </svg>
                    <svg x-show="toast.type === 'warning'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17.2A1.8 1.8 0 004.4 20h15.2a1.8 1.8 0 001.6-2.8L13.7 4.3a1.9 1.9 0 00-3.4 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.5v4m0 3h.01"/>
                    </svg>
                    <svg x-show="toast.type === 'info'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-8h.01"/>
                    </svg>
                </span>

                <div class="min-w-0 flex-1 text-[14px] leading-snug">
                    <p x-show="toast.title" x-text="toast.title" class="font-semibold text-ink-900 mb-0.5"></p>
                    <p x-text="toast.message" class="text-ink-700"></p>
                </div>

                <button
                    type="button"
                    @click="dismiss(toast.id)"
                    aria-label="Tutup notifikasi"
                    class="shrink-0 -mr-1 -mt-1 inline-flex h-8 w-8 items-center justify-center rounded-md text-ink-muted hover:text-ink-900 hover:bg-warm-stone transition-colors duration-150 cursor-pointer"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
        </div>
    </template>
</div>
