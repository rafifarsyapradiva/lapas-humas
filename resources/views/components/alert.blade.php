{{--
    Komponen pemberitahuan inline untuk validasi, catatan etika publikasi, atau umpan balik aksi.
    Tipe: success | error | warning | info
--}}
@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $normalizedType = in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info';

    $config = match ($normalizedType) {
        'success' => [
            'role' => 'status',
            'box' => 'bg-emerald-50/75 text-emerald-950 ring-1 ring-inset ring-emerald-600/18 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]',
            'title' => 'text-emerald-950',
        ],
        'error' => [
            'role' => 'alert',
            'box' => 'bg-red-50/75 text-red-950 ring-1 ring-inset ring-red-600/18 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]',
            'title' => 'text-red-950',
        ],
        'warning' => [
            'role' => 'alert',
            'box' => 'bg-amber-50/78 text-amber-950 ring-1 ring-inset ring-amber-600/20 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]',
            'title' => 'text-amber-950',
        ],
        default => [
            'role' => 'status',
            'box' => 'bg-white/65 text-navy-950 ring-1 ring-inset ring-navy-900/10 shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]',
            'title' => 'text-navy-950',
        ],
    };

    $isDismissible = filter_var($dismissible, FILTER_VALIDATE_BOOLEAN);
@endphp

<div
    @if ($isDismissible)
        x-data="{ visible: true }"
        x-show="visible"
        x-transition:leave="transition ease-in duration-120"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    @endif
    role="{{ $config['role'] }}"
    {{ $attributes->merge(['class' => "rounded-[18px] px-4 py-3.5 md:backdrop-blur-sm {$config['box']}"]) }}
>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0 flex-1 text-[13.5px] leading-relaxed">
            @if (is_string($title) && trim($title) !== '')
                <p class="font-semibold mb-0.5 {{ $config['title'] }}">{{ $title }}</p>
            @endif
            <div>{{ $slot }}</div>
        </div>

        @if ($isDismissible)
            <button
                type="button"
                @click="visible = false"
                aria-label="Tutup pemberitahuan"
                class="shrink-0 -mr-1 -mt-0.5 inline-flex h-7 w-7 items-center justify-center rounded-lg opacity-70 hover:opacity-100 hover:bg-black/5 transition-opacity duration-150 cursor-pointer"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        @endif
    </div>
</div>
