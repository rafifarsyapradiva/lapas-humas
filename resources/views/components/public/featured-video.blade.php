{{--
    Panggung Video Unggulan (Featured Video) dengan Facade Video Player inline (FR-05).
    0 <iframe> pada HTML awal; iframe YouTube/Vimeo/Instagram hanya disuntikkan via Alpine saat tombol Play diklik.
--}}
@props([
    'video',
    'headingLevel' => 'h3',
])

@php
    $headingTag = in_array($headingLevel, ['h2', 'h3', 'h4'], true) ? $headingLevel : 'h3';
    $featuredAutoplayUrl = $video->autoplay_embed_src;
    $featuredVideoFileUrl = $video->video_file_url;
    $featuredPlayable = $featuredVideoFileUrl !== null || $featuredAutoplayUrl !== null;
    $featuredProvider = $video->provider ?? '';
    $featuredExternalUrl = $video->external_url;
    $featuredReleaseDate = $video->created_at?->translatedFormat('d F Y');
@endphp

<article
    x-data="editorialFeaturedVideo(@js([
        'autoplayEmbedSrc' => $featuredAutoplayUrl,
        'videoFileUrl' => $featuredVideoFileUrl,
        'externalUrl' => $featuredExternalUrl,
        'thumbnailUrl' => $video->thumbnail_url,
        'title' => $video->title,
        'provider' => $featuredProvider,
    ]))"
    @editorial-stop-featured-video.window="stop()"
    {{ $attributes->merge(['class' => 'rounded-lg border border-hairline bg-surface overflow-hidden']) }}
>
    <div class="grid grid-cols-1 lg:grid-cols-12">
        {{-- Stage Media (0 <iframe> & 0 <video> di HTML awal; thumbnail utuh semua rasio aspek tanpa crop) --}}
        <div
            :class="{
                'aspect-auto! lg:h-auto! min-h-[560px]! p-4 sm:p-6 flex flex-col items-center justify-center gap-3': playing && !isLocalPlayback && provider === 'instagram',
                'bg-black! aspect-auto! min-h-[380px] lg:min-h-[520px] flex items-center justify-center': playing && isLocalPlayback
            }"
            class="lg:col-span-7 xl:col-span-8 bg-navy-950 relative aspect-video-stage lg:aspect-auto lg:min-h-[460px] lg:h-full overflow-hidden"
        >
            <div
                x-ref="playerHost"
                x-show="playing"
                x-cloak
                :class="isLocalPlayback
                    ? 'w-full h-full max-h-[560px] flex items-center justify-center bg-black'
                    : (provider === 'instagram'
                        ? 'w-full max-w-[350px] mx-auto rounded-md overflow-hidden border border-white/10 bg-white shadow-lg'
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
                        class="group/play relative flex h-full w-full items-center justify-center {{ $featuredProvider === 'instagram' ? 'p-3 sm:p-4' : '' }} text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-light focus-visible:ring-inset"
                    >
                        @if ($video->thumbnail_url !== null)
                            <img
                                src="{{ $video->thumbnail_url }}"
                                alt="{{ $video->title }}"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-contain transition-transform duration-500 ease-out group-hover/play:scale-[1.02]"
                            >
                        @else
                            <div class="h-full w-full bg-navy-900 flex flex-col items-center justify-end pb-10 px-6 text-center" aria-hidden="true">
                                <span class="inline-flex items-center rounded-full border border-white/15 bg-navy-950/70 px-3 py-1 text-[12px] font-medium text-white/80">
                                    {{ $video->provider_label ?? 'Karya Video' }}
                                </span>
                            </div>
                        @endif

                        <span class="absolute inset-0 bg-navy-950/20 group-hover/play:bg-navy-950/10 transition-colors duration-150" aria-hidden="true"></span>

                        <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                            <span class="inline-flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-full bg-surface/95 text-navy-900 border border-white/70 shadow-lg transition-transform duration-150 group-hover/play:scale-105">
                                <svg class="h-7 w-7 sm:h-8 sm:w-8 translate-x-0.5" viewBox="0 0 24 24" fill="currentColor">
                                    <polygon points="6 4 20 12 6 20 6 4"/>
                                </svg>
                            </span>
                        </span>

                        @if (is_string($video->duration) && trim($video->duration) !== '')
                            <span class="absolute bottom-3 right-3 rounded bg-navy-950/85 px-2.5 py-1 text-[13px] font-medium text-white tabular-nums">
                                {{ trim($video->duration) }}
                            </span>
                        @endif
                    </button>
                @else
                    <div class="h-full w-full flex items-center justify-center bg-navy-900 text-white/75 p-6 text-center text-[14px]">
                        Tautan pemutar video sedang tidak tersedia.
                    </div>
                @endif
            </div>
        </div>

        {{-- Panel Sinopsis & Metadata Video Unggulan --}}
        <div class="lg:col-span-5 xl:col-span-4 p-6 sm:p-8 flex flex-col justify-between bg-surface border-t lg:border-t-0 lg:border-l border-hairline">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge status="featured" size="sm">Video Unggulan</x-status-badge>

                    @if (is_string($video->category_label) && trim($video->category_label) !== '')
                        <span class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-0.5 text-[13px] font-medium text-navy-800">
                            {{ trim($video->category_label) }}
                        </span>
                    @endif
                </div>

                <{{ $headingTag }} class="mt-4 font-editorial text-[24px] sm:text-[28px] leading-[1.2] font-normal text-navy-900">
                    {{ $video->title }}
                </{{ $headingTag }}>

                @if (is_string($video->synopsis) && trim($video->synopsis) !== '')
                    <p class="mt-3 text-[15px] leading-relaxed text-ink-700">
                        {{ trim($video->synopsis) }}
                    </p>
                @endif
            </div>

            <div class="mt-6 pt-5 border-t border-hairline space-y-5">
                <dl class="grid grid-cols-1 gap-2.5 text-[14px]">
                    @if (is_string($video->creator_role) && trim($video->creator_role) !== '')
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted shrink-0">Peran Kreator</dt>
                            <dd class="font-medium text-ink-900 text-right">{{ trim($video->creator_role) }}</dd>
                        </div>
                    @endif

                    @if (is_string($video->duration) && trim($video->duration) !== '')
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted shrink-0">Durasi</dt>
                            <dd class="font-medium text-ink-900 tabular-nums text-right">{{ trim($video->duration) }}</dd>
                        </div>
                    @endif

                    @if ($featuredReleaseDate !== null)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted shrink-0">Tanggal Rilis</dt>
                            <dd class="font-medium text-ink-900 text-right">
                                <time datetime="{{ $video->created_at?->format('Y-m-d') }}">
                                    {{ $featuredReleaseDate }}
                                </time>
                            </dd>
                        </div>
                    @endif

                    @if ($video->provider_label !== null)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted shrink-0">Platform</dt>
                            <dd class="font-medium text-ink-900 text-right">{{ $video->provider_label }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($featuredPlayable)
                    <div class="flex flex-col gap-2.5">
                        <button
                            type="button"
                            x-show="!playing"
                            @click="play()"
                            class="btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-md border border-navy bg-navy text-white text-[15px] font-medium hover:bg-navy-800 cursor-pointer"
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
                            class="btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-md border border-hairline bg-warm-stone text-ink-900 text-[15px] font-medium hover:border-border-strong cursor-pointer"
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
                                class="btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-md border border-hairline bg-warm-paper text-navy-900 text-[14px] font-medium hover:bg-warm-stone hover:border-border-strong"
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
        </div>
    </div>
</article>
