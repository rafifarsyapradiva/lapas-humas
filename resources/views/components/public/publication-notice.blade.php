{{--
    Panel Catatan Resmi & Etika Publikasi bergaya iOS 26/27 Liquid Glass Certificate:
    - Tepi kaca mulus 360° (tanpa border-l-4) + diagonal specular bevel ring
    - Double-frame hairline tipis bergaya piagam resmi di bagian dalam
    - Icon glass squircle + micro-eyebrow Verifikasi Publikasi
    - Garis aksen emas-navy pendek pemisah judul dan isi
--}}
@props([
    'notice',
    'headingId' => 'heading-catatan-publikasi',
    'compact' => false,
])

<aside
    aria-labelledby="{{ $headingId }}"
    {{ $attributes->merge([
        'class' => 'liquid-glass-panel ios-liquid-refract ios-bevel-ring rounded-2xl ' . ($compact ? 'p-5 sm:p-6' : 'p-6 sm:p-7'),
    ]) }}
>
    <span class="liquid-glass-orb liquid-glass-orb--navy" aria-hidden="true"></span>
    <span class="liquid-glass-orb liquid-glass-orb--gold" aria-hidden="true"></span>
    <span class="liquid-glass-orb liquid-glass-orb--teal" aria-hidden="true"></span>
    <span data-gsap-sheen class="liquid-glass-sheen" aria-hidden="true"></span>

    {{-- Inner Certificate Hairline Frame (Opsi 3) --}}
    <span
        class="pointer-events-none absolute inset-2 rounded-[12px] border border-navy-900/[0.08] z-[6]"
        aria-hidden="true"
    ></span>

    <div class="relative z-10 space-y-3.5 px-1 py-0.5">
        {{-- Header dengan Icon Glass Squircle & Eyebrow Mikro (Opsi 1) --}}
        <div class="flex items-center gap-3.5">
            <span
                class="liquid-glass-squircle inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-teal"
                aria-hidden="true"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                </svg>
            </span>

            <div class="min-w-0">
                <span class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-gold-dark leading-none">
                    Verifikasi Publikasi
                </span>
                <h3
                    id="{{ $headingId }}"
                    class="mt-1 {{ $compact ? 'text-[15px] sm:text-[16px]' : 'text-[16px]' }} font-semibold text-navy-900 leading-snug"
                >
                    Catatan Resmi &amp; Etika Publikasi
                </h3>
            </div>
        </div>

        {{-- Garis Aksen Emas-Navy Pendek di Dalam Kartu (Opsi 2) --}}
        <div class="flex items-center gap-2.5" aria-hidden="true">
            <span class="h-[2px] w-10 rounded-full bg-gradient-to-r from-navy-700 via-gold to-gold-light/60 shrink-0"></span>
            <span class="h-px flex-1 bg-navy-900/[0.08]"></span>
        </div>

        <p class="{{ $compact ? 'text-[14px] sm:text-[15px]' : 'text-[15px]' }} leading-relaxed text-ink-700">
            {{ $notice }}
        </p>
    </div>
</aside>
