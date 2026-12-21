@php
    $resolvedItemLabel = is_string($itemLabel ?? null) && trim($itemLabel) !== ''
        ? trim($itemLabel)
        : 'album';
    $resolvedAriaLabel = is_string($ariaLabel ?? null) && trim($ariaLabel) !== ''
        ? trim($ariaLabel)
        : 'Navigasi halaman arsip galeri';
    $isCompact = (bool) ($compact ?? false);
    $wrapperClasses = $isCompact
        ? 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3'
        : 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-8 border-t border-hairline';
    $btnHeight = $isCompact ? 'min-h-[36px]' : 'min-h-[44px]';
    $btnRadius = $isCompact ? 'rounded-full' : 'rounded-md';
    $btnSize = $isCompact ? 'min-w-[36px] text-[13px]' : 'min-w-[44px] text-[14px]';
    $idleSurface = $isCompact
        ? 'border-white/90 bg-white/70 text-navy-900 shadow-[0_0_0_0.75px_rgba(15,36,62,0.09),inset_0_1px_1px_rgba(255,255,255,0.95)] hover:bg-white/95 hover:shadow-[0_0_0_0.75px_rgba(15,36,62,0.18),inset_0_1.5px_1px_rgba(255,255,255,1)]'
        : 'border-hairline bg-surface text-navy-900 hover:bg-navy-50 hover:border-navy';
    $disabledSurface = $isCompact
        ? 'border-white/50 bg-navy-900/[0.03] text-slate-400'
        : 'border-hairline bg-warm-stone text-ink-muted/65';
@endphp

@if ($paginator->hasPages())
    <nav
        role="navigation"
        aria-label="{{ $resolvedAriaLabel }}"
        class="{{ $wrapperClasses }}"
    >
        {{-- Ringkasan Jumlah Item --}}
        <p class="{{ $isCompact ? 'text-[13px] text-slate-600' : 'text-[14px] text-ink-muted' }} tabular-nums text-center sm:text-left">
            @if ($paginator->firstItem() !== null && $paginator->lastItem() !== null)
                Menampilkan
                <span class="font-semibold text-navy-950">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-navy-950">{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-semibold text-navy-950">{{ $paginator->total() }}</span>
                {{ $resolvedItemLabel }}
            @else
                Halaman
                <span class="font-semibold text-navy-950">{{ $paginator->currentPage() }}</span>
                (tersedia <span class="font-semibold text-navy-950">{{ $paginator->lastPage() }}</span> halaman,
                <span class="font-semibold text-navy-950">{{ $paginator->total() }}</span>
                {{ $resolvedItemLabel }})
            @endif
        </p>

        {{-- Navigasi Ringkas Mobile (< 640px) --}}
        <div class="flex sm:hidden items-center justify-between gap-2">
            @if ($paginator->onFirstPage())
                <span
                    aria-disabled="true"
                    class="inline-flex items-center justify-center gap-1.5 {{ $btnHeight }} px-3.5 {{ $btnRadius }} border {{ $disabledSurface }} text-[13px] font-medium select-none"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                    </svg>
                    <span>Sebelumnya</span>
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    class="btn-editorial inline-flex items-center justify-center gap-1.5 {{ $btnHeight }} px-3.5 {{ $btnRadius }} border {{ $idleSurface }} text-[13px] font-medium"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                    </svg>
                    <span>Sebelumnya</span>
                </a>
            @endif

            <span class="text-[12.5px] font-medium text-slate-600 tabular-nums whitespace-nowrap">
                Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="btn-editorial inline-flex items-center justify-center gap-1.5 {{ $btnHeight }} px-3.5 {{ $btnRadius }} border {{ $idleSurface }} text-[13px] font-medium"
                >
                    <span>Berikutnya</span>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                    </svg>
                </a>
            @else
                <span
                    aria-disabled="true"
                    class="inline-flex items-center justify-center gap-1.5 {{ $btnHeight }} px-3.5 {{ $btnRadius }} border {{ $disabledSurface }} text-[13px] font-medium select-none"
                >
                    <span>Berikutnya</span>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                    </svg>
                </span>
            @endif
        </div>

        {{-- Navigasi Nomor Halaman Lengkap (>= 640px) --}}
        <div class="hidden sm:flex items-center gap-1.5 flex-wrap justify-end">
            {{-- Tombol Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span
                    aria-disabled="true"
                    aria-label="Halaman sebelumnya"
                    class="inline-flex items-center justify-center gap-1.5 {{ $btnHeight }} px-3 {{ $btnRadius }} border {{ $disabledSurface }} text-[13px] font-medium select-none"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                    </svg>
                    <span>Sebelumnya</span>
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    aria-label="Halaman sebelumnya"
                    class="btn-editorial inline-flex items-center justify-center gap-1.5 {{ $btnHeight }} px-3 {{ $btnRadius }} border {{ $idleSurface }} text-[13px] font-medium"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                    </svg>
                    <span>Sebelumnya</span>
                </a>
            @endif

            {{-- Daftar Nomor Halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span
                        aria-hidden="true"
                        class="inline-flex items-center justify-center {{ $btnHeight }} min-w-[28px] px-1.5 text-[13px] text-slate-500 select-none"
                    >
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span
                                aria-current="page"
                                class="inline-flex items-center justify-center {{ $btnHeight }} {{ $btnSize }} px-2.5 {{ $btnRadius }} border border-navy bg-navy text-white font-semibold tabular-nums select-none shadow-[0_1px_2px_rgba(10,25,43,0.16)]"
                            >
                                {{ $page }}
                            </span>
                        @else
                            <a
                                href="{{ $url }}"
                                aria-label="Halaman {{ $page }}"
                                class="btn-editorial inline-flex items-center justify-center {{ $btnHeight }} {{ $btnSize }} px-2.5 {{ $btnRadius }} border {{ $idleSurface }} font-medium tabular-nums"
                            >
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Tombol Berikutnya --}}
            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    aria-label="Halaman berikutnya"
                    class="btn-editorial inline-flex items-center justify-center gap-1.5 {{ $btnHeight }} px-3 {{ $btnRadius }} border {{ $idleSurface }} text-[13px] font-medium"
                >
                    <span>Berikutnya</span>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                    </svg>
                </a>
            @else
                <span
                    aria-disabled="true"
                    aria-label="Halaman berikutnya"
                    class="inline-flex items-center justify-center gap-1.5 {{ $btnHeight }} px-3 {{ $btnRadius }} border {{ $disabledSurface }} text-[13px] font-medium select-none"
                >
                    <span>Berikutnya</span>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
