{{--
    Kartu video karya publik (16:9 Facade trigger membuka Modal Cinema pada parent Alpine `editorialVideoGallery`).
    Mendukung `clientFilter` opsional untuk tab instan di Beranda maupun mode SSR penuh di /video.
--}}
@props([
    'video',
    'headingLevel' => 'h3',
    'clientFilter' => false,
    'priority' => false,
])

@php
    $headingTag = in_array($headingLevel, ['h2', 'h3', 'h4'], true) ? $headingLevel : 'h3';
    $useClientFilter = filter_var($clientFilter, FILTER_VALIDATE_BOOLEAN);
    $isPriority = filter_var($priority, FILTER_VALIDATE_BOOLEAN);
    $itemCategoryLabel = trim((string) ($video->category_label ?? ''));
    $itemDuration = trim((string) ($video->duration ?? ''));
    $itemCreatorRole = trim((string) ($video->creator_role ?? ''));
    $itemSynopsis = trim((string) ($video->synopsis ?? ''));
    $itemPlayable = $video->video_file_url !== null || $video->autoplay_embed_src !== null;
    $thumbUrl = $video->thumbnail_url;
    $thumbSrcset = public_image_srcset($thumbUrl, [420]);
@endphp

<article
    @if ($useClientFilter) x-show="matchesCategory(@js($itemCategoryLabel))" @endif
    {{ $attributes->merge(['class' => 'editorial-card liquid-glass-card group flex flex-col rounded-[22px] overflow-hidden']) }}
>
    <div class="aspect-video-stage editorial-zoom bg-navy-950 relative">
        @if ($itemPlayable)
            <button
                type="button"
                @click="openVideoById({{ $video->id }}, $event.currentTarget)"
                aria-label="Putar video: {{ $video->title }}"
                class="group/vbtn relative block h-full w-full text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-light focus-visible:ring-inset"
            >
                @if ($thumbUrl !== null)
                    <img
                        src="{{ $thumbUrl }}"
                        @if ($thumbSrcset !== null)
                            srcset="{{ $thumbSrcset }}"
                            sizes="(min-width: 1024px) 390px, (min-width: 768px) 46vw, 94vw"
                        @endif
                        alt="{{ $video->title }}"
                        width="720"
                        height="405"
                        @if ($isPriority)
                            fetchpriority="high"
                            decoding="async"
                        @else
                            loading="lazy"
                            decoding="async"
                        @endif
                        class="h-full w-full object-contain"
                    >
                @else
                    <div class="h-full w-full bg-navy-900 flex flex-col items-center justify-end pb-5 px-4 text-center" aria-hidden="true">
                        <span class="inline-flex items-center rounded-full border border-white/15 bg-navy-950/70 px-2.5 py-0.5 text-[11px] font-medium text-white/80">
                            {{ $video->provider_label ?? 'Karya Video' }}
                        </span>
                    </div>
                @endif

                <span class="absolute inset-0 bg-navy-950/20 group-hover/vbtn:bg-navy-950/10 transition-colors duration-150" aria-hidden="true"></span>

                <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                    <span class="liquid-glass-play ios-liquid-droplet ios-bevel-ring inline-flex h-13 w-13 items-center justify-center rounded-full text-navy-900">
                        <svg class="h-5 w-5 translate-x-0.5" viewBox="0 0 24 24" fill="currentColor">
                            <polygon points="6 4 20 12 6 20 6 4"/>
                        </svg>
                    </span>
                </span>

                @if ($itemDuration !== '')
                    <span class="ios-bevel-ring absolute bottom-2.5 right-2.5 rounded-full bg-navy-950/75 md:bg-navy-950/40 md:backdrop-blur-md px-2.5 py-0.5 text-[12px] font-medium text-white tabular-nums shadow-[0_0_0_0.5px_rgba(10,25,43,0.28),0_6px_14px_-4px_rgba(10,25,43,0.45)]">
                        {{ $itemDuration }}
                    </span>
                @endif
            </button>
        @else
            <div class="h-full w-full flex items-center justify-center bg-navy-900 text-white/70 text-[13px]">
                Video tidak tersedia
            </div>
        @endif
    </div>

    <div class="p-5 flex-1 flex flex-col">
        <div class="flex items-center justify-between gap-2 text-[13px]">
            @if ($itemCategoryLabel !== '')
                <span class="liquid-glass-tag inline-flex items-center rounded-full px-2.5 py-0.5 font-medium text-navy-800 truncate">
                    {{ $itemCategoryLabel }}
                </span>
            @else
                <span class="liquid-glass-tag inline-flex items-center rounded-full px-2.5 py-0.5 font-medium text-ink-700">
                    Video
                </span>
            @endif

            @if ($video->created_at !== null)
                <time
                    datetime="{{ $video->created_at->format('Y-m-d') }}"
                    class="text-ink-muted whitespace-nowrap"
                >
                    {{ $video->created_at->translatedFormat('d F Y') }}
                </time>
            @endif
        </div>

        <{{ $headingTag }} class="mt-3 font-editorial text-[20px] leading-[1.3] font-normal text-navy-900 group-hover:text-navy-700 transition-colors duration-150">
            @if ($itemPlayable)
                <button
                    type="button"
                    @click="openVideoById({{ $video->id }}, $event.currentTarget)"
                    class="text-left cursor-pointer hover:text-navy-700 focus-visible:outline-none focus-visible:underline"
                >
                    {{ $video->title }}
                </button>
            @else
                {{ $video->title }}
            @endif
        </{{ $headingTag }}>

        @if ($itemSynopsis !== '')
            <p class="mt-2 mb-4 text-[14px] leading-relaxed text-ink-muted line-clamp-2">
                {{ $itemSynopsis }}
            </p>
        @endif

        <div class="mt-auto pt-4 border-t border-navy-900/[0.08] flex items-center justify-between gap-3 text-[13px]">
            <span class="text-ink-muted truncate">
                {{ $itemCreatorRole !== '' ? $itemCreatorRole : ($video->provider_label ?? 'Karya Video') }}
            </span>

            @if ($itemPlayable)
                <button
                    type="button"
                    @click="openVideoById({{ $video->id }}, $event.currentTarget)"
                    class="editorial-link inline-flex items-center gap-1 min-h-[44px] py-1 font-medium text-navy-900 whitespace-nowrap cursor-pointer shrink-0"
                >
                    <span>Tonton</span>
                    <svg class="editorial-arrow h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                    </svg>
                </button>
            @endif
        </div>
    </div>
</article>
