{{--
    Panggung Video Unggulan (Featured Video) dengan Facade Video Player inline (FR-05).
    0 <iframe> pada HTML awal; iframe YouTube/Vimeo/Instagram hanya disuntikkan via Alpine saat tombol Play diklik.
--}}
@props([
    'video',
    'headingLevel' => 'h3',
    'variant' => 'split',
    'priority' => false,
])

@php
    $headingTag = in_array($headingLevel, ['h2', 'h3', 'h4'], true) ? $headingLevel : 'h3';
    $isPortraitCard = $variant === 'portrait-card';
    $isPriority = filter_var($priority, FILTER_VALIDATE_BOOLEAN);
    $featuredAutoplayUrl = $video->autoplay_embed_src;
    $featuredVideoFileUrl = $video->video_file_url;
    $featuredPlayable = $featuredVideoFileUrl !== null || $featuredAutoplayUrl !== null;
    $featuredProvider = $video->provider ?? '';
    $featuredExternalUrl = $video->external_url;
    $thumbUrl = $video->thumbnail_url;
    $thumbSrcset = public_image_srcset($thumbUrl, [420]);
@endphp

@if ($isPortraitCard)
    <article
        x-data="editorialFeaturedVideo(@js([
            'id' => $video->id,
            'autoplayEmbedSrc' => $featuredAutoplayUrl,
            'videoFileUrl' => $featuredVideoFileUrl,
            'externalUrl' => $featuredExternalUrl,
            'thumbnailUrl' => $video->thumbnail_url,
            'title' => $video->title,
            'provider' => $featuredProvider,
        ]))"
        @editorial-stop-featured-video.window="if (!$event.detail?.exceptId || $event.detail.exceptId !== id) stop()"
        {{ $attributes->merge(['class' => 'liquid-glass-card rounded-[24px] p-3 flex flex-col h-full']) }}
    >
        {{-- Stage Media Portrait 9:16 --}}
        <div
            :class="{
                'aspect-auto! min-h-[520px]! p-3 flex flex-col items-center justify-center gap-3': playing && !isLocalPlayback && provider === 'instagram',
                'bg-black! flex items-center justify-center': playing && isLocalPlayback
            }"
            class="w-full aspect-[9/16] rounded-[18px] bg-navy-950 relative overflow-hidden ring-1 ring-black/10"
        >
            <div
                x-ref="playerHost"
                x-show="playing"
                x-cloak
                :class="isLocalPlayback
                    ? 'absolute inset-0 h-full w-full flex items-center justify-center bg-black'
                    : (provider === 'instagram'
                        ? 'w-full max-w-[350px] mx-auto rounded-2xl overflow-hidden border border-white/15 bg-white shadow-lg'
                        : 'absolute inset-0 h-full w-full')"
            ></div>

            <p
                x-show="playing && !isLocalPlayback && provider === 'instagram'"
                x-cloak
                class="text-[12px] text-white/75 text-center max-w-[320px] leading-snug"
            >
                Jika pemutar Instagram dibatasi oleh kebijakan Meta/privasi browser, gunakan tombol <strong>Buka Langsung di Instagram</strong>.
            </p>

            <div x-show="!playing" class="absolute inset-0 h-full w-full">
                @if ($featuredPlayable)
                    <button
                        type="button"
                        @click="play()"
                        aria-label="Putar video: {{ $video->title }}"
                        class="group/play relative flex h-full w-full items-center justify-center text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-light focus-visible:ring-inset"
                    >
                        @if ($thumbUrl !== null)
                            <img
                                src="{{ $thumbUrl }}"
                                @if ($thumbSrcset !== null)
                                    srcset="{{ $thumbSrcset }}"
                                    sizes="(min-width: 768px) 380px, 72vw"
                                @endif
                                alt="{{ $video->title }}"
                                width="540"
                                height="960"
                                @if ($isPriority)
                                    fetchpriority="high"
                                    decoding="async"
                                @else
                                    loading="lazy"
                                    decoding="async"
                                @endif
                                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover/play:scale-[1.02]"
                            >
                        @else
                            <div class="h-full w-full bg-navy-900 flex flex-col items-center justify-end pb-8 px-5 text-center" aria-hidden="true">
                                <span class="inline-flex items-center rounded-full border border-white/15 bg-navy-950/70 px-3 py-1 text-[12px] font-medium text-white/80">
                                    {{ $video->provider_label ?? 'Video' }}
                                </span>
                            </div>
                        @endif

                        <span class="absolute inset-0 bg-navy-950/20 group-hover/play:bg-navy-950/10 transition-colors duration-150" aria-hidden="true"></span>

                        <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                            <span class="liquid-glass-play ios-liquid-droplet ios-bevel-ring inline-flex h-15 w-15 sm:h-16 sm:w-16 items-center justify-center rounded-full text-navy-900">
                                <svg class="h-6 w-6 sm:h-7 sm:w-7 translate-x-0.5" viewBox="0 0 24 24" fill="currentColor">
                                    <polygon points="6 4 20 12 6 20 6 4"/>
                                </svg>
                            </span>
                        </span>
                    </button>
                @else
                    <div class="h-full w-full flex items-center justify-center bg-navy-900 text-white/75 p-5 text-center text-[14px]">
                        Tautan pemutar video sedang tidak tersedia.
                    </div>
                @endif
            </div>
        </div>

        {{-- Konten Ringkas Kartu Portrait --}}
        <div class="px-2 pt-4 pb-1 flex-1 flex flex-col">
            @if ($video->is_featured)
                <div class="mb-2.5 flex flex-wrap items-center gap-2">
                    <x-status-badge status="featured" size="sm">Video Unggulan</x-status-badge>
                </div>
            @endif

            <{{ $headingTag }} class="font-editorial text-[20px] sm:text-[22px] leading-[1.25] font-normal text-navy-900">
                {{ $video->title }}
            </{{ $headingTag }}>

            @if (is_string($video->synopsis) && trim($video->synopsis) !== '')
                <p class="mt-2 text-[14px] leading-relaxed text-ink-700 line-clamp-3">
                    {{ trim($video->synopsis) }}
                </p>
            @endif

            @if ($featuredPlayable)
                <div class="mt-auto pt-4 flex flex-col gap-2">
                    <button
                        type="button"
                        x-show="!playing"
                        @click="play()"
                        class="liquid-glass-pill-active btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-white text-[14px] font-medium hover:brightness-110 cursor-pointer"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <polygon points="6 4 20 12 6 20 6 4"/>
                        </svg>
                        <span>Putar Video</span>
                    </button>

                    <button
                        type="button"
                        x-show="playing"
                        x-cloak
                        @click="stop()"
                        class="liquid-glass-pill-idle btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-ink-900 text-[14px] font-medium cursor-pointer"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="6" y="6" width="12" height="12" rx="1"/>
                        </svg>
                        <span>Hentikan Pemutaran</span>
                    </button>

                    @if ($featuredProvider === 'instagram' && $featuredExternalUrl !== null)
                        <a
                            href="{{ $featuredExternalUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="liquid-glass-pill-idle btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-navy-900 text-[14px] font-medium"
                        >
                            <span>Buka Langsung di Instagram</span>
                            <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                            </svg>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </article>
@else
    <article
        x-data="editorialFeaturedVideo(@js([
            'id' => $video->id,
            'autoplayEmbedSrc' => $featuredAutoplayUrl,
            'videoFileUrl' => $featuredVideoFileUrl,
            'externalUrl' => $featuredExternalUrl,
            'thumbnailUrl' => $video->thumbnail_url,
            'title' => $video->title,
            'provider' => $featuredProvider,
        ]))"
        @editorial-stop-featured-video.window="if (!$event.detail?.exceptId || $event.detail.exceptId !== id) stop()"
        {{ $attributes->merge(['class' => 'liquid-glass-panel rounded-[28px] overflow-hidden']) }}
    >
        <div class="relative z-10 flex flex-col md:flex-row">
            {{-- Stage Media Portrait 9:16 (0 <iframe> & 0 <video> di HTML awal) --}}
            <div
                :class="{
                    'aspect-auto! min-h-[560px]! p-4 flex flex-col items-center justify-center gap-3': playing && !isLocalPlayback && provider === 'instagram',
                    'bg-black! flex items-center justify-center': playing && isLocalPlayback
                }"
                class="w-full md:w-[300px] lg:w-[330px] xl:w-[350px] shrink-0 bg-navy-950 relative aspect-[9/16] overflow-hidden md:rounded-l-[28px]"
            >
                <div
                    x-ref="playerHost"
                    x-show="playing"
                    x-cloak
                    :class="isLocalPlayback
                        ? 'absolute inset-0 h-full w-full flex items-center justify-center bg-black'
                        : (provider === 'instagram'
                            ? 'w-full max-w-[350px] mx-auto rounded-2xl overflow-hidden border border-white/15 bg-white shadow-lg'
                            : 'absolute inset-0 h-full w-full')"
                ></div>

                <p
                    x-show="playing && !isLocalPlayback && provider === 'instagram'"
                    x-cloak
                    class="text-[12px] text-white/75 text-center max-w-[350px] leading-snug"
                >
                    Jika pemutar Instagram dibatasi oleh kebijakan Meta/privasi browser, gunakan tombol <strong>Buka Langsung di Instagram</strong>.
                </p>

                <div x-show="!playing" class="absolute inset-0 h-full w-full">
                    @if ($featuredPlayable)
                        <button
                            type="button"
                            @click="play()"
                            aria-label="Putar video unggulan: {{ $video->title }}"
                            class="group/play relative flex h-full w-full items-center justify-center text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-light focus-visible:ring-inset"
                        >
                            @if ($thumbUrl !== null)
                                <img
                                    src="{{ $thumbUrl }}"
                                    @if ($thumbSrcset !== null)
                                        srcset="{{ $thumbSrcset }}"
                                        sizes="(min-width: 1024px) 350px, (min-width: 768px) 300px, 94vw"
                                    @endif
                                    alt="{{ $video->title }}"
                                    width="540"
                                    height="960"
                                    @if ($isPriority)
                                        fetchpriority="high"
                                        decoding="async"
                                    @else
                                        loading="lazy"
                                        decoding="async"
                                    @endif
                                    class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover/play:scale-[1.02]"
                                >
                            @else
                                <div class="h-full w-full bg-navy-900 flex flex-col items-center justify-end pb-10 px-6 text-center" aria-hidden="true">
                                    <span class="inline-flex items-center rounded-full border border-white/15 bg-navy-950/70 px-3 py-1 text-[12px] font-medium text-white/80">
                                        {{ $video->provider_label ?? 'Video' }}
                                    </span>
                                </div>
                            @endif

                            <span class="absolute inset-0 bg-navy-950/20 group-hover/play:bg-navy-950/10 transition-colors duration-150" aria-hidden="true"></span>

                            <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                <span class="liquid-glass-play ios-liquid-droplet ios-bevel-ring inline-flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-full text-navy-900">
                                    <svg class="h-7 w-7 sm:h-8 sm:w-8 translate-x-0.5" viewBox="0 0 24 24" fill="currentColor">
                                        <polygon points="6 4 20 12 6 20 6 4"/>
                                    </svg>
                                </span>
                            </span>
                        </button>
                    @else
                        <div class="h-full w-full flex items-center justify-center bg-navy-900 text-white/75 p-6 text-center text-[14px]">
                            Tautan pemutar video sedang tidak tersedia.
                        </div>
                    @endif
                </div>
            </div>

            {{-- Panel Sinopsis Video Unggulan --}}
            <div class="flex-1 min-w-0 p-6 sm:p-8 lg:p-10 flex flex-col justify-between bg-white/25 border-t md:border-t-0 md:border-l border-white/50">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge status="featured" size="sm">Video Unggulan</x-status-badge>
                    </div>

                    <{{ $headingTag }} class="mt-4 font-editorial text-[24px] sm:text-[28px] lg:text-[32px] leading-[1.2] font-normal text-navy-900 max-w-2xl">
                        {{ $video->title }}
                    </{{ $headingTag }}>

                    @if (is_string($video->synopsis) && trim($video->synopsis) !== '')
                        <p class="mt-3 text-[15px] sm:text-[16px] leading-relaxed text-ink-700 max-w-2xl">
                            {{ trim($video->synopsis) }}
                        </p>
                    @endif
                </div>

                @if ($featuredPlayable)
                    <div class="mt-6 pt-5 border-t border-navy-900/10">
                        <div class="flex flex-col sm:flex-row sm:flex-wrap gap-2.5">
                            <button
                                type="button"
                                x-show="!playing"
                                @click="play()"
                                class="liquid-glass-pill-active btn-editorial inline-flex w-full sm:w-auto sm:min-w-[180px] items-center justify-center gap-2 min-h-[44px] px-6 py-2 rounded-full text-white text-[15px] font-medium hover:brightness-110 cursor-pointer"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <polygon points="6 4 20 12 6 20 6 4"/>
                                </svg>
                                <span>Putar Video</span>
                            </button>

                            <button
                                type="button"
                                x-show="playing"
                                x-cloak
                                @click="stop()"
                                class="liquid-glass-pill-idle btn-editorial inline-flex w-full sm:w-auto sm:min-w-[180px] items-center justify-center gap-2 min-h-[44px] px-6 py-2 rounded-full text-ink-900 text-[15px] font-medium cursor-pointer"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <rect x="6" y="6" width="12" height="12" rx="1"/>
                                </svg>
                                <span>Hentikan Pemutaran</span>
                            </button>

                            @if ($featuredProvider === 'instagram' && $featuredExternalUrl !== null)
                                <a
                                    href="{{ $featuredExternalUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="liquid-glass-pill-idle btn-editorial inline-flex w-full sm:w-auto items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-full text-navy-900 text-[14px] font-medium"
                                >
                                    <span>Buka Langsung di Instagram</span>
                                    <svg class="editorial-arrow h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </article>
@endif
