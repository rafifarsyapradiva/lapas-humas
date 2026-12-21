{{--
    Pita Ringkasan Statistik dinamis (mode auto dari DB ter-cache atau manual dari site_settings).
    Digunakan bersama pada Beranda (/) dan halaman Tentang (/tentang).
--}}
@props([
    'stats',
    'ariaLabel' => 'Ringkasan statistik dokumentasi',
])

@php
    $items = is_array($stats['items'] ?? null) ? $stats['items'] : [];
@endphp

@if ($items !== [])
    <section
        aria-label="{{ $ariaLabel }}"
        data-surface="dark"
        {{ $attributes->merge(['class' => 'relative overflow-hidden bg-navy-950 text-white border-y border-white/10 py-8 sm:py-10']) }}
    >
        {{-- Ambient luminous orbs for authentic iOS 26/27 Liquid Glass refraction --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="liquid-glass-orb liquid-glass-orb--navy -top-24 -left-16 h-64 w-64 opacity-70"></div>
            <div class="liquid-glass-orb liquid-glass-orb--gold -bottom-28 left-1/2 -translate-x-1/2 h-56 w-80 opacity-35"></div>
            <div class="liquid-glass-orb liquid-glass-orb--teal -top-20 -right-12 h-60 w-60 opacity-45"></div>
        </div>

        <div class="editorial-wrap relative z-10">
            <dl class="liquid-glass-stats-bar ios-bevel-ring grid grid-cols-1 sm:grid-cols-3 rounded-3xl overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-white/[0.12]">
                @foreach ($items as $index => $stat)
                    <div
                        data-reveal-item
                        style="--reveal-delay: {{ $index * 90 }}ms"
                        class="liquid-glass-stats-item group relative px-6 py-5 sm:px-8 sm:py-6 transition-colors duration-300"
                    >
                        <dd
                            x-data="editorialStatCounter(@js($stat['formatted']))"
                            x-text="display"
                            class="font-editorial text-[clamp(2rem,2.4vw+1rem,2.85rem)] leading-none font-normal text-white tabular-nums drop-shadow-[0_2px_10px_rgba(255,255,255,0.16)]"
                        >
                            {{ $stat['formatted'] }}
                        </dd>
                        <dt class="mt-2.5 flex items-center gap-2.5 text-[14px] sm:text-[15px] text-white/80 font-normal">
                            <span
                                data-reveal-line
                                style="--reveal-delay: {{ ($index * 90) + 120 }}ms"
                                class="w-4 h-px bg-gold-light/90 shadow-[0_0_8px_rgba(232,211,162,0.55)] shrink-0"
                                aria-hidden="true"
                            ></span>
                            <span>{{ $stat['label'] }}</span>
                        </dt>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
@endif
