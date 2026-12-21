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
        'secondary' => 'bg-white/75 text-navy-900 border-white/85 shadow-[0_0_0_0.75px_rgba(15,36,62,0.09),inset_0_1px_0_rgba(255,255,255,0.96),0_6px_16px_-10px_rgba(15,36,62,0.18)] hover:bg-white/95',
        'outline' => 'bg-white/55 text-navy-900 border-white/80 shadow-[0_0_0_0.75px_rgba(15,36,62,0.12),inset_0_1px_0_rgba(255,255,255,0.92),0_4px_12px_-8px_rgba(15,36,62,0.14)] hover:bg-white/88',
        'danger' => 'bg-gradient-to-b from-red-600 to-red-700 text-white border-white/25 shadow-[inset_0_1px_0_rgba(255,255,255,0.35),0_8px_18px_-10px_rgba(185,28,28,0.55)] hover:brightness-105',
        'ghost' => 'bg-transparent text-slate-700 border-transparent hover:bg-white/55 hover:text-navy-950',
        default => 'bg-gradient-to-b from-[#1a3a5e] to-[#0f243e] text-white border-white/25 shadow-[inset_0_1.25px_0_rgba(255,255,255,0.36),inset_0_-1.5px_2px_rgba(6,15,28,0.38),0_10px_22px_-10px_rgba(15,36,62,0.52)] hover:brightness-110',
    };

    $sizeClasses = match ($size) {
        'sm' => 'min-h-[36px] px-3.5 py-1.5 text-[13.5px] gap-1.5',
        'lg' => 'min-h-[46px] px-6 py-2.5 text-[15px] gap-2.5',
        default => 'min-h-[42px] px-4.5 py-2 text-[14px] gap-2',
    };

    $baseClasses = 'btn-editorial inline-flex items-center justify-center rounded-full border font-medium leading-snug whitespace-nowrap select-none cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed disabled:pointer-events-none';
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
