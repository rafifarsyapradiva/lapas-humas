{{--
    Tampilan kosong (empty state) yang tenang dan rapi untuk tabel admin maupun section publik.
    Ikon bawaan: folder | photo | video | instagram | search | chart (atau gunakan slot `icon`).
--}}
@props([
    'title' => 'Belum ada data tersedia',
    'description' => null,
    'icon' => 'folder',
    'compact' => false,
])

@php
    $isCompact = filter_var($compact, FILTER_VALIDATE_BOOLEAN);
    $paddingClasses = $isCompact ? 'px-5 py-8' : 'px-6 py-12 sm:px-10 sm:py-14';
@endphp

<div {{ $attributes->merge(['class' => "rounded-xl border border-dashed border-slate-300/90 bg-slate-50/70 text-center {$paddingClasses}"]) }}>
    <div class="mx-auto inline-flex h-11 w-11 items-center justify-center rounded-xl bg-white text-navy-800 border border-slate-200/90 shadow-xs" aria-hidden="true">
        @if ($icon instanceof \Illuminate\View\ComponentSlot)
            {{ $icon }}
        @else
            @switch($icon)
                @case('photo')
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                        <circle cx="8.5" cy="10" r="1.5"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                    </svg>
                    @break

                @case('video')
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                    </svg>
                    @break

                @case('instagram')
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                        <circle cx="12" cy="12" r="4"/>
                        <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                    </svg>
                    @break

                @case('search')
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                    </svg>
                    @break

                @case('chart')
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h16M7 16v-5M12 16V8M17 16v-3"/>
                    </svg>
                    @break

                @default
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                    </svg>
            @endswitch
        @endif
    </div>

    <h3 class="mt-4 font-editorial text-xl font-medium text-navy-900">
        {{ $title }}
    </h3>

    @if (is_string($description) && trim($description) !== '')
        <p class="mt-2 mx-auto max-w-md text-[15px] text-ink-muted leading-relaxed">
            {{ $description }}
        </p>
    @endif

    @if (trim((string) $slot) !== '')
        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            {{ $slot }}
        </div>
    @endif
</div>
