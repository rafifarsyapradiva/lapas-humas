@php
    $resolvedItemLabel = is_string($itemLabel ?? null) && trim($itemLabel) !== ''
        ? trim($itemLabel)
        : 'album';
    $resolvedAriaLabel = is_string($ariaLabel ?? null) && trim($ariaLabel) !== ''
        ? trim($ariaLabel)
        : 'Navigasi halaman arsip galeri';
    $isCompact = (bool) ($compact ?? false);
    $wrapperClasses = $isCompact
        ? 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4'
        : 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-8 border-t border-hairline';
@endphp

@if ($paginator->hasPages())
    <nav
        role="navigation"
        aria-label="{{ $resolvedAriaLabel }}"
        class="{{ $wrapperClasses }}"
    >
        {{-- Ringkasan Jumlah Item --}}
        <p class="text-[14px] text-ink-muted tabular-nums text-center sm:text-left">
            @if ($paginator->firstItem() !== null && $paginator->lastItem() !== null)
                Menampilkan
                <span class="font-medium text-navy-900">{{ $paginator->firstItem() }}</span>–<span class="font-medium text-navy-900">{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-medium text-navy-900">{{ $paginator->total() }}</span>
                {{ $resolvedItemLabel }}
            @else
                Halaman
                <span class="font-medium text-navy-900">{{ $paginator->currentPage() }}</span>
                (tersedia <span class="font-medium text-navy-900">{{ $paginator->lastPage() }}</span> halaman,
                <span class="font-medium text-navy-900">{{ $paginator->total() }}</span>
                {{ $resolvedItemLabel }})
            @endif
        </p>

        {{-- Navigasi Ringkas Mobile (< 640px) --}}
        <div class="flex sm:hidden items-center justify-between gap-2">
            @if ($paginator->onFirstPage())
                <span
                    aria-disabled="true"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-md border border-hairline bg-warm-stone text-[14px] font-medium text-ink-muted/65 select-none"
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
                    class="btn-editorial inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-md border border-hairline bg-surface text-[14px] font-medium text-navy-900 hover:bg-navy-50 hover:border-navy"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/>
                    </svg>
                    <span>Sebelumnya</span>
                </a>
            @endif

            <span class="text-[13px] font-medium text-ink-muted tabular-nums whitespace-nowrap">
                Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="btn-editorial inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-md border border-hairline bg-surface text-[14px] font-medium text-navy-900 hover:bg-navy-50 hover:border-navy"
                >
                    <span>Berikutnya</span>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                    </svg>
                </a>
            @else
                <span
                    aria-disabled="true"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-md border border-hairline bg-warm-stone text-[14px] font-medium text-ink-muted/65 select-none"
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
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 rounded-md border border-hairline bg-warm-stone text-[14px] font-medium text-ink-muted/65 select-none"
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
                    class="btn-editorial inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 rounded-md border border-hairline bg-surface text-[14px] font-medium text-navy-900 hover:bg-navy-50 hover:border-navy"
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
                        class="inline-flex items-center justify-center min-h-[44px] min-w-[36px] px-2 text-[14px] text-ink-muted select-none"
                    >
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span
                                aria-current="page"
                                class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-md border border-navy bg-navy text-white text-[14px] font-medium tabular-nums select-none"
                            >
                                {{ $page }}
                            </span>
                        @else
                            <a
                                href="{{ $url }}"
                                aria-label="Halaman {{ $page }}"
                                class="btn-editorial inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-md border border-hairline bg-surface text-ink-700 text-[14px] font-medium tabular-nums hover:bg-navy-50 hover:border-navy hover:text-navy-900"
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
                    class="btn-editorial inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 rounded-md border border-hairline bg-surface text-[14px] font-medium text-navy-900 hover:bg-navy-50 hover:border-navy"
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
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 rounded-md border border-hairline bg-warm-stone text-[14px] font-medium text-ink-muted/65 select-none"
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
