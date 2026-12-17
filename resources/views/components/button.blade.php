{{--
    Komponen tombol serbaguna (polimorfik <button> atau <a> saat prop `href` diisi).
    Varian: primary | secondary | outline | danger | ghost
    Ukuran: sm | md | lg
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'loading' => false,
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'bg-warm-stone text-ink-900 border-hairline hover:bg-[#EAE6DD] hover:border-border-strong',
        'outline' => 'bg-transparent text-navy-900 border-navy/35 hover:bg-navy-50 hover:border-navy',
        'danger' => 'bg-danger text-white border-danger hover:bg-danger-dark hover:border-danger-dark',
        'ghost' => 'bg-transparent text-ink-700 border-transparent hover:bg-warm-stone hover:text-ink-900',
        default => 'bg-navy text-white border-navy hover:bg-navy-800 hover:border-navy-800',
    };

    $sizeClasses = match ($size) {
        'sm' => 'min-h-[38px] px-3.5 py-1.5 text-[14px] gap-1.5',
        'lg' => 'min-h-[48px] px-6 py-2.5 text-[16px] gap-2.5',
        default => 'min-h-[44px] px-5 py-2 text-[15px] gap-2',
    };

    $baseClasses = 'btn-editorial inline-flex items-center justify-center rounded-md border font-medium leading-snug whitespace-nowrap select-none cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed disabled:pointer-events-none';
    $classes = trim("{$baseClasses} {$variantClasses} {$sizeClasses}");
    $isLoading = filter_var($loading, FILTER_VALIDATE_BOOLEAN);
@endphp

@if (is_string($href) && trim($href) !== '')
    <a
        href="{{ $href }}"
        @if ($isLoading) aria-busy="true" aria-disabled="true" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($isLoading)
            <svg class="h-4 w-4 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/>
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/>
            </svg>
        @endif
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @if ($isLoading) disabled aria-busy="true" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($isLoading)
            <svg class="h-4 w-4 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/>
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/>
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
