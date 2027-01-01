{{--
    Header section publik bergaya editorial dengan label tipis (eyebrow), heading serif,
    deskripsi opsional, serta slot `actions` sejajar tepi kanan di desktop.
--}}
@props([
    'title',
    'eyebrow' => null,
    'description' => null,
    'headingLevel' => 'h2',
    'headingId' => null,
])

@php
    $tag = in_array($headingLevel, ['h1', 'h2', 'h3'], true) ? $headingLevel : 'h2';

    $headingSizeClasses = match ($tag) {
        'h1' => 'text-[clamp(2rem,3vw+1.1rem,3.25rem)] leading-[1.12]',
        'h3' => 'text-[clamp(1.375rem,1vw+1rem,1.875rem)] leading-[1.22]',
        default => 'text-[clamp(1.625rem,1.8vw+1rem,2.5rem)] leading-[1.16]',
    };
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col md:flex-row md:items-end md:justify-between gap-4 md:gap-8']) }}>
    <div class="min-w-0 space-y-2.5">
        @if (is_string($eyebrow) && trim($eyebrow) !== '')
            <p class="inline-flex items-center gap-2.5 text-[13px] font-medium text-gold-dark leading-snug">
                <span class="w-6 h-px bg-gold shrink-0" aria-hidden="true"></span>
                <span>{{ $eyebrow }}</span>
            </p>
        @endif

        <{{ $tag }}
            @if (is_string($headingId) && trim($headingId) !== '') id="{{ $headingId }}" @endif
            class="font-editorial font-bold text-navy-900 break-words {{ $headingSizeClasses }}"
        >
            {{ $title }}
        </{{ $tag }}>

        @if (is_string($description) && trim($description) !== '')
            <p class="text-[16px] text-ink-muted leading-relaxed editorial-measure break-words">
                {{ $description }}
            </p>
        @endif
    </div>

    @isset($actions)
        <div class="shrink-0 flex flex-wrap items-center gap-3">
            {{ $actions }}
        </div>
    @endisset
</div>
