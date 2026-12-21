{{--
    Tampilan kosong (empty state) tenang tanpa bingkai putus-putus atau kotak ikon dekoratif.
--}}
@props([
    'title' => 'Belum ada data tersedia',
    'description' => null,
    'icon' => 'folder',
    'compact' => false,
])

@php
    $isCompact = filter_var($compact, FILTER_VALIDATE_BOOLEAN);
    $paddingClasses = $isCompact ? 'px-5 py-10' : 'px-6 py-14 sm:px-10 sm:py-16';
@endphp

<div {{ $attributes->merge(['class' => "text-center {$paddingClasses}"]) }}>
    <h3 class="text-[15.5px] font-semibold text-navy-950">
        {{ $title }}
    </h3>

    @if (is_string($description) && trim($description) !== '')
        <p class="mt-1.5 mx-auto max-w-sm text-[13.5px] text-slate-500 leading-relaxed">
            {{ $description }}
        </p>
    @endif

    @if (trim((string) $slot) !== '')
        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            {{ $slot }}
        </div>
    @endif
</div>
