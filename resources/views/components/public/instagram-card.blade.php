{{--
    Kartu Highlight Instagram publik (rasio seragam 4:5, thumbnail WebP lokal, badge jenis unggahan,
    tombol pratinjau modal on-demand, dan tautan tracking /go/instagram/{highlight}).
--}}
@props([
    'highlight',
    'handle' => '@lapasperempuansemarang',
    'priority' => false,
])

@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $isPriority = filter_var($priority, FILTER_VALIDATE_BOOLEAN);
    $highlightHref = Route::has('go.instagram.highlight')
        ? route('go.instagram.highlight', ['highlight' => $highlight->id])
        : $highlight->post_url;
    $trimmedCaption = trim((string) ($highlight->caption ?? ''));
    $cardCaption = trim((string) (preg_replace('/(?:\s+#[\p{L}\p{N}_-]+)+$/u', '', $trimmedCaption) ?? $trimmedCaption));
    if ($cardCaption === '') {
        $cardCaption = $trimmedCaption;
    }
    $igAltText = $cardCaption !== ''
        ? Str::limit($cardCaption, 110)
        : sprintf('Unggahan %s %s', $highlight->post_type_label, $handle);
    $thumbUrl = $highlight->thumbnail_url;
    $thumbSrcset = public_image_srcset($thumbUrl, [420]);
@endphp

<article {{ $attributes->merge(['class' => 'editorial-card liquid-glass-card group flex flex-col rounded-[22px] overflow-hidden']) }}>
    <button
        type="button"
        @click="openById({{ $highlight->id }}, $event.currentTarget)"
        aria-label="Pratinjau unggahan {{ $highlight->post_type_label }} {{ $handle }}{{ $trimmedCaption !== '' ? ': ' . Str::limit($trimmedCaption, 70) : '' }}"
        class="aspect-instagram editorial-zoom bg-warm-stone relative z-10 block w-full text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy focus-visible:ring-inset"
    >
        @if ($thumbUrl !== null)
            <img
                src="{{ $thumbUrl }}"
                @if ($thumbSrcset !== null)
                    srcset="{{ $thumbSrcset }}"
                    sizes="(min-width: 1024px) 390px, (min-width: 640px) 46vw, 94vw"
                @endif
                alt="{{ $igAltText }}"
                width="720"
                height="900"
                @if ($isPriority)
                    fetchpriority="high"
                    decoding="async"
                @else
                    loading="lazy"
                    decoding="async"
                @endif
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

        @if ($cardCaption !== '')
            <p class="mt-3 mb-4 text-[15px] leading-relaxed text-ink-700 line-clamp-2">
                {{ $cardCaption }}
            </p>
        @endif

        <div class="mt-auto pt-3 border-t border-navy-900/[0.08] flex items-center justify-between gap-2 relative z-10">
            <button
                type="button"
                @click="openById({{ $highlight->id }}, $event.currentTarget)"
                class="relative z-10 inline-flex items-center gap-1.5 min-h-[44px] pr-2 text-[14px] font-medium text-ink-700 hover:text-navy-900 whitespace-nowrap cursor-pointer transition-colors duration-150"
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
