{{--
    Kartu album foto publik konsisten dengan Landing Page (rasio 4:3, zoom halus 1.025x,
    angkat kartu 2px, tanpa caption di bawah foto, serta jenjang heading fleksibel untuk WCAG).
--}}
@props([
    'album',
    'headingLevel' => 'h2',
    'priority' => false,
])

@php
    $headingTag = in_array($headingLevel, ['h2', 'h3', 'h4'], true) ? $headingLevel : 'h2';
    $isPriority = filter_var($priority, FILTER_VALIDATE_BOOLEAN);
    $albumHref = route('gallery.show', ['slug' => $album->slug]);
    $coverUrl = $album->cover_url;
    $coverSrcset = public_image_srcset($coverUrl, [420]);
    $categoryName = $album->category?->name ?? 'Dokumentasi';
    $photosCount = (int) ($album->photos_count ?? 0);
@endphp

<article {{ $attributes->merge(['class' => 'editorial-card liquid-glass-card group relative flex flex-col rounded-[22px] overflow-hidden']) }}>
    <div class="aspect-editorial-card editorial-zoom bg-warm-stone relative">
        @if ($coverUrl !== null)
            <img
                src="{{ $coverUrl }}"
                @if ($coverSrcset !== null)
                    srcset="{{ $coverSrcset }}"
                    sizes="(min-width: 1024px) 390px, (min-width: 768px) 46vw, 94vw"
                @endif
                alt="{{ $album->title }}"
                width="720"
                height="540"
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
            <div class="h-full w-full flex items-center justify-center bg-navy-50 text-navy-700/60" aria-hidden="true">
                <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <circle cx="8.5" cy="10" r="1.5"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                </svg>
            </div>
        @endif
    </div>

    <div class="p-5 flex-1 flex flex-col">
        <div class="flex items-center justify-between gap-2 text-[13px]">
            <span class="liquid-glass-tag inline-flex items-center rounded-full px-2.5 py-0.5 font-medium text-navy-800 truncate">
                {{ $categoryName }}
            </span>
            <span class="inline-flex items-center gap-1.5 text-ink-muted tabular-nums whitespace-nowrap shrink-0">
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <circle cx="8.5" cy="10" r="1.5"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                </svg>
                <span>{{ $photosCount }} foto</span>
            </span>
        </div>

        <{{ $headingTag }} class="mt-3 mb-4 font-editorial text-[21px] leading-[1.3] font-normal text-navy-900 group-hover:text-navy-700 transition-colors duration-150">
            <a
                href="{{ $albumHref }}"
                class="after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-navy focus-visible:after:ring-inset"
            >
                {{ $album->title }}
            </a>
        </{{ $headingTag }}>

        <div class="mt-auto pt-4 border-t border-navy-900/[0.08] flex items-center justify-between gap-3 text-[14px]">
            <time
                datetime="{{ $album->event_date?->format('Y-m-d') }}"
                class="text-ink-muted"
            >
                {{ $album->formatted_event_date }}
            </time>
            <span class="inline-flex items-center gap-1 font-medium text-navy-900 whitespace-nowrap" aria-hidden="true">
                <span>Buka Album</span>
                <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </span>
        </div>
    </div>
</article>
