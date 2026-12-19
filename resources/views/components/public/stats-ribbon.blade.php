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
        {{ $attributes->merge(['class' => 'bg-navy-900 text-white border-y border-white/10']) }}
    >
        <div class="editorial-wrap py-6 sm:py-8">
            <dl class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
                @foreach ($items as $index => $stat)
                    @php
                        $colPadding = match ($index) {
                            0 => 'py-4 sm:py-1 sm:pr-8',
                            1 => 'py-4 sm:py-1 sm:px-8',
                            default => 'py-4 sm:py-1 sm:pl-8',
                        };
                    @endphp
                    <div
                        data-reveal-item
                        style="--reveal-delay: {{ $index * 90 }}ms"
                        class="{{ $colPadding }}"
                    >
                        <dd
                            x-data="editorialStatCounter(@js($stat['formatted']))"
                            x-text="display"
                            class="font-editorial text-[clamp(2rem,2.2vw+1rem,2.75rem)] leading-none font-normal text-white tabular-nums"
                        >
                            {{ $stat['formatted'] }}
                        </dd>
                        <dt class="mt-2.5 flex items-center gap-2.5 text-[14px] sm:text-[15px] text-white/80 font-normal">
                            <span
                                data-reveal-line
                                style="--reveal-delay: {{ ($index * 90) + 120 }}ms"
                                class="w-4 h-px bg-gold-light shrink-0"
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
