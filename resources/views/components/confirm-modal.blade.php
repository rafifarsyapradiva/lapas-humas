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
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/38 backdrop-blur-md"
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
            class="admin-modal-panel w-full max-w-md p-6"
        >
            <div class="space-y-1.5">
                <h2 id="{{ $titleId }}" x-text="title" class="text-[17px] font-semibold text-navy-950 leading-snug tracking-tight">
                    {{ $title }}
                </h2>
                <p id="{{ $descId }}" x-text="message" class="text-[13.5px] text-slate-600 leading-relaxed">
                    {{ $message }}
                </p>
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                <button
                    x-ref="cancelButton"
                    type="button"
                    @click="closeModal()"
                    class="admin-glass-pill-btn btn-editorial inline-flex items-center justify-center min-h-[40px] px-4.5 text-navy-900 text-[14px] font-medium cursor-pointer"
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
                        :class="variant === 'danger' ? 'bg-danger border-danger hover:bg-danger-dark hover:border-danger-dark shadow-[inset_0_1px_0_rgba(255,255,255,0.28),0_8px_18px_-8px_rgba(185,28,28,0.45)]' : 'bg-navy border-navy hover:bg-navy-800 hover:border-navy-800'"
                        class="btn-editorial inline-flex items-center justify-center min-h-[40px] px-4.5 rounded-full border text-white text-[14px] font-medium disabled:opacity-55 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <span x-text="submitting ? 'Memproses...' : confirmText">{{ $confirmText }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
