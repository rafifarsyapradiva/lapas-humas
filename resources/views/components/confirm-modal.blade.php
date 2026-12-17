{{--
    Modal konfirmasi aksesibel (WCAG Dialog + focus trap + Escape close + restore focus) berbasis Alpine.js.
    Mendukung dua pola pemakaian:
    1) Global per halaman (direkomendasikan untuk tabel CRUD):
       <x-confirm-modal name="delete-album" />
       lalu tombol hapus memicu:
       @click="$dispatch('open-confirm-modal', { name: 'delete-album', action: '...', title: '...', message: '...' })"
    2) Langsung dengan prop `action` dan opsional slot `trigger`.
--}}
@props([
    'name' => 'confirm-modal',
    'title' => 'Konfirmasi Penghapusan',
    'message' => 'Data yang dihapus tidak dapat dikembalikan. Apakah Anda yakin ingin melanjutkan?',
    'action' => '',
    'method' => 'DELETE',
    'confirmText' => 'Ya, Hapus',
    'cancelText' => 'Batal',
    'variant' => 'danger',
])

@php
    $modalConfig = [
        'name' => $name,
        'title' => $title,
        'message' => $message,
        'action' => $action,
        'method' => strtoupper($method),
        'confirmText' => $confirmText,
        'cancelText' => $cancelText,
        'variant' => $variant,
    ];
    $titleId = 'confirm-modal-title-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $name);
    $descId = 'confirm-modal-desc-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $name);
@endphp

<div
    x-data="editorialConfirmModal(@js($modalConfig))"
    @open-confirm-modal.window="openModal($event.detail)"
    @keydown.window="handleKeydown($event)"
    {{ $attributes }}
>
    @isset($trigger)
        <div @click="openModal()">
            {{ $trigger }}
        </div>
    @endisset

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-120"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-950/60"
        @click.self="closeModal()"
    >
        <div
            x-ref="dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="{{ $titleId }}"
            aria-describedby="{{ $descId }}"
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-120"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
            class="w-full max-w-md rounded-lg border border-hairline bg-surface p-6 shadow-xl"
        >
            <div class="flex items-start gap-4">
                <span
                    :class="variant === 'danger' ? 'bg-danger-soft text-danger border-danger-border' : 'bg-navy-50 text-navy-900 border-navy-100'"
                    class="shrink-0 inline-flex h-11 w-11 items-center justify-center rounded-full border"
                    aria-hidden="true"
                >
                    <svg x-show="variant === 'danger'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17.2A1.8 1.8 0 004.4 20h15.2a1.8 1.8 0 001.6-2.8L13.7 4.3a1.9 1.9 0 00-3.4 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.5v4m0 3h.01"/>
                    </svg>
                    <svg x-show="variant !== 'danger'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-8h.01"/>
                    </svg>
                </span>

                <div class="min-w-0 flex-1">
                    <h2 id="{{ $titleId }}" x-text="title" class="font-editorial text-xl font-medium text-navy-900 leading-snug">
                        {{ $title }}
                    </h2>
                    <p id="{{ $descId }}" x-text="message" class="mt-2 text-[15px] text-ink-muted leading-relaxed">
                        {{ $message }}
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <button
                    x-ref="cancelButton"
                    type="button"
                    @click="closeModal()"
                    class="btn-editorial inline-flex items-center justify-center min-h-[44px] px-5 rounded-md border border-hairline bg-warm-stone text-ink-900 text-[15px] font-medium hover:bg-[#EAE6DD] hover:border-border-strong cursor-pointer"
                >
                    <span x-text="cancelText">{{ $cancelText }}</span>
                </button>

                <form :action="action" method="POST" @submit="submitting = true" class="contents">
                    @csrf
                    <input type="hidden" name="_method" :value="method" :disabled="method === 'POST'">

                    <button
                        type="submit"
                        :disabled="submitting || !action"
                        :aria-busy="submitting.toString()"
                        :class="variant === 'danger' ? 'bg-danger border-danger hover:bg-danger-dark hover:border-danger-dark' : 'bg-navy border-navy hover:bg-navy-800 hover:border-navy-800'"
                        class="btn-editorial inline-flex items-center justify-center min-h-[44px] px-5 rounded-md border text-white text-[15px] font-medium disabled:opacity-55 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <span x-text="submitting ? 'Memproses...' : confirmText">{{ $confirmText }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
