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
            'box' => 'bg-success-soft border-success-border text-success',
            'accent' => 'border-l-success',
            'iconColor' => 'text-success',
        ],
        'error' => [
            'role' => 'alert',
            'box' => 'bg-danger-soft border-danger-border text-danger-dark',
            'accent' => 'border-l-danger',
            'iconColor' => 'text-danger',
        ],
        'warning' => [
            'role' => 'alert',
            'box' => 'bg-warning-soft border-warning-border text-warning',
            'accent' => 'border-l-gold-dark',
            'iconColor' => 'text-warning',
        ],
        default => [
            'role' => 'status',
            'box' => 'bg-teal-soft border-teal-border text-teal-dark',
            'accent' => 'border-l-teal',
            'iconColor' => 'text-teal',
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
    {{ $attributes->merge(['class' => "rounded-md border border-l-[3px] p-4 {$config['box']} {$config['accent']}"]) }}
>
    <div class="flex items-start gap-3">
        <span class="shrink-0 mt-0.5 {{ $config['iconColor'] }}" aria-hidden="true">
            @switch($normalizedType)
                @case('success')
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.25 2.25L15.5 9.5"/>
                    </svg>
                    @break

                @case('error')
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                    </svg>
                    @break

                @case('warning')
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17.2A1.8 1.8 0 004.4 20h15.2a1.8 1.8 0 001.6-2.8L13.7 4.3a1.9 1.9 0 00-3.4 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.5v4m0 3h.01"/>
                    </svg>
                    @break

                @default
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-8h.01"/>
                    </svg>
            @endswitch
        </span>

        <div class="min-w-0 flex-1 text-[14px] leading-relaxed">
            @if (is_string($title) && trim($title) !== '')
                <p class="font-semibold mb-1">{{ $title }}</p>
            @endif
            <div>{{ $slot }}</div>
        </div>

        @if ($isDismissible)
            <button
                type="button"
                @click="visible = false"
                aria-label="Tutup pemberitahuan"
                class="shrink-0 -mr-1 -mt-1 inline-flex h-8 w-8 items-center justify-center rounded-md opacity-75 hover:opacity-100 hover:bg-black/5 transition-opacity duration-150 cursor-pointer"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        @endif
    </div>
</div>
