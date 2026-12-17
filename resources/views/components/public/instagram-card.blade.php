{{--
    Kartu Highlight Instagram publik (rasio seragam 4:5, thumbnail WebP lokal, badge jenis unggahan,
    tombol pratinjau modal on-demand, dan tautan tracking /go/instagram/{highlight}).
--}}
@props([
    'highlight',
    'handle' => '@lapasperempuansemarang',
])

@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $highlightHref = Route::has('go.instagram.highlight')
        ? route('go.instagram.highlight', ['highlight' => $highlight->id])
        : $highlight->post_url;
    $trimmedCaption = trim((string) ($highlight->caption ?? ''));
    $igAltText = $trimmedCaption !== ''
        ? Str::limit($trimmedCaption, 110)
        : sprintf('Unggahan %s %s', $highlight->post_type_label, $handle);
@endphp

<article {{ $attributes->merge(['class' => 'editorial-card group flex flex-col rounded-lg border border-hairline bg-surface overflow-hidden']) }}>
    <button
        type="button"
        @click="openById({{ $highlight->id }}, $event.currentTarget)"
        aria-label="Pratinjau unggahan {{ $highlight->post_type_label }} {{ $handle }}{{ $trimmedCaption !== '' ? ': ' . Str::limit($trimmedCaption, 70) : '' }}"
        class="aspect-instagram editorial-zoom bg-warm-stone relative block w-full text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy focus-visible:ring-inset"
    >
        @if ($highlight->thumbnail_url !== null)
            <img
                src="{{ $highlight->thumbnail_url }}"
                alt="{{ $igAltText }}"
                width="720"
                height="900"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover"
            >
        @else
            <span class="h-full w-full flex items-center justify-center bg-navy-50 text-navy-700/60" aria-hidden="true">
                <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="3" y="3" width="18" height="18" rx="5"/>
                    <circle cx="12" cy="12" r="4"/>
                    <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                </svg>
            </span>
        @endif

        <span
            aria-hidden="true"
            class="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-md bg-navy-950/80 px-2.5 py-1.5 text-[12px] font-medium text-white border border-white/15 opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-150"
        >
            <svg class="h-3.5 w-3.5 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
            <span>Pratinjau</span>
        </span>
    </button>

    <div class="p-5 flex-1 flex flex-col">
        <div class="flex items-center justify-between gap-2">
            <x-status-badge :status="$highlight->post_type" size="sm" />

            @if ($highlight->formatted_posted_at !== null)
                <time
                    datetime="{{ $highlight->posted_at?->format('Y-m-d') }}"
                    class="text-[13px] text-ink-muted whitespace-nowrap"
                >
                    {{ $highlight->formatted_posted_at }}
                </time>
            @endif
        </div>

        @if ($trimmedCaption !== '')
            <p class="mt-3 mb-4 text-[15px] leading-relaxed text-ink-700 line-clamp-2">
                {{ $trimmedCaption }}
            </p>
        @endif

        <div class="mt-auto pt-3 border-t border-hairline/70 flex items-center justify-between gap-2">
            <button
                type="button"
                @click="openById({{ $highlight->id }}, $event.currentTarget)"
                class="inline-flex items-center gap-1.5 min-h-[44px] pr-2 text-[14px] font-medium text-ink-700 hover:text-navy-900 whitespace-nowrap cursor-pointer transition-colors duration-150"
            >
                <svg class="h-4 w-4 shrink-0 text-gold-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
                <span>Pratinjau</span>
            </button>

            <a
                href="{{ $highlightHref }}"
                target="_blank"
                rel="noopener noreferrer"
                class="editorial-link inline-flex items-center gap-1.5 min-h-[44px] pl-2 text-[14px] font-medium text-navy-900 whitespace-nowrap shrink-0"
            >
                <span>Lihat di Instagram</span>
                <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                </svg>
            </a>
        </div>
    </div>
</article>
