@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Facades\Vite;
    use Illuminate\Support\Str;

    $siteName = trim((string) site_setting('site_name', 'Portal Dokumentasi Lapas Perempuan Semarang'));
    if ($siteName === '') {
        $siteName = 'Portal Dokumentasi Lapas Perempuan Semarang';
    }

    $siteTagline = trim((string) site_setting('site_tagline', ''));

    $defaultMetaTitle = trim((string) site_setting('seo_meta_title', $siteName));
    if ($defaultMetaTitle === '') {
        $defaultMetaTitle = $siteName;
    }

    $defaultMetaDescription = trim((string) site_setting('seo_meta_description', ''));

    $ogImageSetting = trim((string) site_setting('seo_og_image_path', ''));
    $defaultOgImageUrl = '';
    if ($ogImageSetting !== '') {
        if (Str::startsWith($ogImageSetting, ['http://', 'https://'])) {
            $defaultOgImageUrl = $ogImageSetting;
        } else {
            $diskUrl = Storage::disk((string) config('media.disk', 'public'))->url(ltrim($ogImageSetting, '/'));
            $defaultOgImageUrl = Str::startsWith($diskUrl, ['http://', 'https://']) ? $diskUrl : url($diskUrl);
        }
    }

    $yieldPlain = static function (string $section, string $default = '') use ($__env): string {
        $raw = trim((string) $__env->yieldContent($section, $default));

        return html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    };

    $pageTitle = $yieldPlain('title', $defaultMetaTitle);
    if ($pageTitle === '') {
        $pageTitle = $defaultMetaTitle;
    }

    $pageDescription = $yieldPlain('meta_description', $defaultMetaDescription);
    $metaRobots = $yieldPlain('robots', 'index, follow');
    $canonicalUrl = $yieldPlain('canonical', url()->current());
    $ogType = $yieldPlain('og_type', 'website');
    $ogTitle = $yieldPlain('og_title', $pageTitle);
    $ogDescription = $yieldPlain('og_description', $pageDescription);
    $ogUrl = $yieldPlain('og_url', $canonicalUrl);
    $ogImage = $yieldPlain('og_image', $defaultOgImageUrl);
    if ($ogImage !== '' && ! Str::startsWith($ogImage, ['http://', 'https://'])) {
        $ogImage = url($ogImage);
    }
    $ogImageAlt = $yieldPlain('og_image_alt', $ogTitle);
    $twitterCard = $yieldPlain('twitter_card', 'summary_large_image');
    $cspNonce = Vite::cspNonce();

    $instagramHandle = trim((string) site_setting('instagram_handle', '@lapasperempuansemarang'));
    if ($instagramHandle === '') {
        $instagramHandle = '@lapasperempuansemarang';
    }

    $instagramUrl = trim((string) site_setting('instagram_url', 'https://www.instagram.com/lapasperempuansemarang/'));
    if ($instagramUrl === '') {
        $instagramUrl = 'https://www.instagram.com/lapasperempuansemarang/';
    }

    $instagramHref = Route::has('go.instagram.profile')
        ? route('go.instagram.profile')
        : $instagramUrl;

    $contactEmail = trim((string) site_setting('contact_email', ''));
    $contactWhatsapp = trim((string) site_setting('contact_whatsapp', ''));
    $contactWhatsappDigits = preg_replace('/\D+/', '', $contactWhatsapp) ?? '';
    $contactAddress = trim((string) site_setting('contact_address', ''));
    $footerDisclaimer = trim((string) site_setting('footer_disclaimer', ''));
    $footerCopyright = trim((string) site_setting('footer_copyright', '© ' . now()->year . ' ' . $siteName));
    if ($footerCopyright === '') {
        $footerCopyright = '© ' . now()->year . ' ' . $siteName;
    }

    $isHome = request()->routeIs('home') || request()->is('/');
    $isGallery = request()->routeIs('gallery.*') || request()->is('galeri') || request()->is('galeri/*');
    $isInstagram = request()->routeIs('instagram.*') || request()->is('instagram') || request()->is('instagram/*');
    $isVideo = request()->routeIs('video.*') || request()->is('video') || request()->is('video/*');
    $isAbout = request()->routeIs('about.*') || request()->is('tentang') || request()->is('tentang/*');

    $homeHref = Route::has('home') ? route('home') : url('/');
    $galleryHref = Route::has('gallery.index') ? route('gallery.index') : url('/galeri');
    $instagramPageHref = Route::has('instagram.index') ? route('instagram.index') : url('/instagram');
    $videoPageHref = Route::has('video.index') ? route('video.index') : url('/video');
    $aboutPageHref = Route::has('about.index') ? route('about.index') : url('/tentang');

    $navItems = [
        [
            'label' => 'Beranda',
            'href' => $homeHref,
            'active' => $isHome,
        ],
        [
            'label' => 'Dokumentasi',
            'href' => $galleryHref,
            'active' => $isGallery,
        ],
        [
            'label' => 'Berita',
            'href' => $instagramPageHref,
            'active' => $isInstagram,
        ],
        [
            'label' => 'Video',
            'href' => $videoPageHref,
            'active' => $isVideo,
        ],
        [
            'label' => 'Tentang',
            'href' => $aboutPageHref,
            'active' => $isAbout,
        ],
    ];
    $publicLogoUrl = public_logo_url();
    $publicLogoSrcset = public_logo_srcset();
    $publicFaviconUrl = public_favicon_url();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#E9EFF6">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    @if ($pageDescription !== '')
        <meta name="description" content="{{ $pageDescription }}">
    @endif
    <meta name="robots" content="{{ $metaRobots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="icon" type="image/png" href="{{ $publicFaviconUrl }}">

    {{-- Open Graph & Social Sharing Meta --}}
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    @if ($ogDescription !== '')
        <meta property="og:description" content="{{ $ogDescription }}">
    @endif
    <meta property="og:url" content="{{ $ogUrl }}">
    @if ($ogImage !== '')
        <meta property="og:image" content="{{ $ogImage }}">
        @if ($ogImageAlt !== '')
            <meta property="og:image:alt" content="{{ $ogImageAlt }}">
        @endif
    @endif

    <meta name="twitter:card" content="{{ $twitterCard }}">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    @if ($ogDescription !== '')
        <meta name="twitter:description" content="{{ $ogDescription }}">
    @endif
    @if ($ogImage !== '')
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif

    {{-- Typography: Plus Jakarta Sans (hanya bobot yang dipakai, non-render-blocking + font-display: swap) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap">
    <link id="public-google-fonts" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet" media="print">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet"></noscript>

    @vite(['resources/css/public.css', 'resources/js/public.js'])

    @if (is_string($cspNonce) && $cspNonce !== '')
        <script nonce="{{ $cspNonce }}">
    @else
        <script>
    @endif
        (function () {
            var fontLink = document.getElementById('public-google-fonts');
            if (fontLink) {
                var activateFonts = function () {
                    fontLink.media = 'all';
                };
                if (fontLink.sheet) {
                    activateFonts();
                } else {
                    fontLink.addEventListener('load', activateFonts, { once: true });
                    window.addEventListener('load', activateFonts, { once: true });
                }
            }
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.documentElement.classList.add('m-reveal');
            }
        })();
    </script>

    @stack('head')
</head>
<body class="public-liquid-shell min-h-screen flex flex-col text-ink-900 antialiased selection:bg-navy selection:text-white">
    {{-- Calm daylight ambient optical pools for authentic iOS 26/27 Liquid Glass refraction --}}
    <div class="public-ambient-layer" aria-hidden="true">
        <div class="public-ambient-pool public-ambient-pool--navy"></div>
        <div class="public-ambient-pool public-ambient-pool--teal"></div>
        <div class="public-ambient-pool public-ambient-pool--gold"></div>
    </div>
    {{-- Hidden SVG Optical Refraction Filters for iOS 26/27 Liquid Glass (objectBoundingBox safe) --}}
    <svg
        id="ios-liquid-glass-defs"
        class="pointer-events-none fixed h-0 w-0 overflow-hidden"
        width="0"
        height="0"
        aria-hidden="true"
        focusable="false"
    >
        <defs>
            {{-- Bevel Lens Filter (objectBoundingBox): tengah 100% bening & tajam, tepi membias halus tanpa ghosting --}}
            <filter
                id="ios-liquid-lens"
                filterUnits="objectBoundingBox"
                primitiveUnits="objectBoundingBox"
                x="0"
                y="0"
                width="1"
                height="1"
                color-interpolation-filters="sRGB"
            >
                <feImage
                    id="ios-lens-map-bar"
                    x="0"
                    y="0"
                    width="1"
                    height="1"
                    preserveAspectRatio="none"
                    result="lensMap"
                    href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 128 128'%3E%3Crect width='128' height='128' fill='rgb(128,128,128)'/%3E%3C/svg%3E"
                />
                <feDisplacementMap
                    in="SourceGraphic"
                    in2="lensMap"
                    scale="0.014"
                    xChannelSelector="R"
                    yChannelSelector="G"
                />
            </filter>

            {{-- Convex Droplet Lens Filter (objectBoundingBox): lengkungan optik tetesan kaca untuk tombol bulat & kapsul --}}
            <filter
                id="ios-liquid-droplet"
                filterUnits="objectBoundingBox"
                primitiveUnits="objectBoundingBox"
                x="0"
                y="0"
                width="1"
                height="1"
                color-interpolation-filters="sRGB"
            >
                <feImage
                    id="ios-lens-map-droplet"
                    x="0"
                    y="0"
                    width="1"
                    height="1"
                    preserveAspectRatio="none"
                    result="dropletMap"
                    href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 128 128'%3E%3Crect width='128' height='128' fill='rgb(128,128,128)'/%3E%3C/svg%3E"
                />
                <feDisplacementMap
                    in="SourceGraphic"
                    in2="dropletMap"
                    scale="0.075"
                    xChannelSelector="R"
                    yChannelSelector="G"
                />
            </filter>
        </defs>
    </svg>

    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>

    {{-- Sticky Floating iOS 26/27 Liquid Glass Pill Navigation Bar (Zero Layout Shift) --}}
    <header
        x-data="editorialPublicNav()"
        @keydown.escape.window="close(true)"
        @resize.window="handleResize()"
        :class="scrolled ? 'is-scrolled' : ''"
        class="editorial-header sticky top-0 z-40 w-full"
    >
        <div class="editorial-wrap">
            <div class="editorial-nav-shell ios-liquid-refract ios-bevel-ring">
                <div
                    class="editorial-scroll-progress"
                    :style="`transform: scaleX(${scrollProgress})`"
                    aria-hidden="true"
                ></div>
                <div class="editorial-nav-inner flex items-center justify-between gap-3 sm:gap-4 px-4 sm:px-5 lg:px-6">
                    {{-- Site Identity --}}
                    <a
                        href="{{ $homeHref }}"
                        class="group inline-flex items-center gap-2.5 sm:gap-3 min-w-0 max-w-[240px] sm:max-w-[340px] lg:max-w-[300px] xl:max-w-[440px] rounded-full"
                    >
                        <span class="shrink-0 inline-flex items-center justify-center rounded-xl px-1 py-0.5 transition-transform duration-300 group-hover:scale-[1.03]">
                            <img
                                src="{{ $publicLogoUrl }}"
                                @if ($publicLogoSrcset !== null)
                                    srcset="{{ $publicLogoSrcset }}"
                                    sizes="80px"
                                @endif
                                alt="Logo {{ $siteName }}"
                                width="75"
                                height="44"
                                decoding="async"
                                class="editorial-nav-logo h-10 sm:h-11 w-auto max-w-[140px] object-contain"
                            >
                        </span>
                        <span class="min-w-0">
                            <span class="block font-editorial text-[15px] sm:text-[16px] font-semibold leading-tight text-navy-900 group-hover:text-navy-700 truncate">
                                {{ $siteName }}
                            </span>
                            @if ($siteTagline !== '')
                                <span class="hidden xl:block text-[12px] leading-tight text-ink-muted truncate mt-0.5">
                                    {{ $siteTagline }}
                                </span>
                            @endif
                        </span>
                    </a>

                    {{-- Desktop Navigation (iOS Floating Pill Links) --}}
                    <nav aria-label="Navigasi utama" class="editorial-nav-pill-group hidden lg:flex items-center gap-1">
                        @foreach ($navItems as $item)
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                class="editorial-nav-item whitespace-nowrap px-3.5 py-2 rounded-full text-[14px] font-medium {{ $item['active'] ? 'is-active text-navy-900' : 'text-ink-700 hover:text-navy-900' }}"
                            >
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    {{-- Right Actions (Instagram CTA + Mobile Hamburger) --}}
                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            href="{{ $instagramHref }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="ios-liquid-cta hidden sm:inline-flex items-center justify-center gap-2 h-10 px-4 rounded-full bg-navy text-white text-[13.5px] font-medium whitespace-nowrap"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                <circle cx="12" cy="12" r="4"/>
                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                            </svg>
                            <span>Ikuti Instagram</span>
                        </a>

                        <button
                            x-ref="menuToggle"
                            type="button"
                            @click="toggle()"
                            :aria-expanded="mobileMenuOpen.toString()"
                            aria-controls="public-mobile-nav"
                            :aria-label="mobileMenuOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                            class="ios-glass-icon-btn lg:hidden inline-flex h-10 w-10 items-center justify-center rounded-full text-navy-900 cursor-pointer"
                        >
                            <svg x-show="!mobileMenuOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                            </svg>
                            <svg x-show="mobileMenuOpen" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Mobile Navigation Drawer (Floating iOS Liquid Glass Sheet) --}}
            <div
                id="public-mobile-nav"
                x-show="mobileMenuOpen"
                x-cloak
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.98]"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.98]"
                class="editorial-mobile-drawer ios-liquid-refract ios-bevel-ring lg:hidden mt-2.5 rounded-3xl max-h-[calc(100svh-var(--nav-height)-24px)] overflow-y-auto"
            >
                <nav aria-label="Navigasi seluler" class="px-4 py-4">
                <ul class="space-y-1.5">
                    @foreach ($navItems as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @click="close(false)"
                                @if ($item['active']) aria-current="page" @endif
                                class="flex items-center justify-between min-h-[48px] px-4 rounded-2xl text-[15.5px] font-medium transition-all duration-200 {{ $item['active'] ? 'bg-white/80 text-navy-900 shadow-[0_0_0_0.75px_rgba(255,255,255,0.95),0_4px_14px_-6px_rgba(15,36,62,0.18)]' : 'text-ink-700 hover:bg-white/50 hover:text-navy-900' }}"
                            >
                                <span>{{ $item['label'] }}</span>
                                @if ($item['active'])
                                    <span class="h-2 w-2 rounded-full bg-gold shadow-[0_0_8px_rgba(184,145,70,0.55)]" aria-hidden="true"></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="pt-3.5 mt-3.5 border-t border-navy-900/10">
                    <a
                        href="{{ $instagramHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="close(false)"
                        class="ios-liquid-cta inline-flex w-full items-center justify-center gap-2 min-h-[48px] px-5 py-2.5 text-center rounded-full text-white text-[15px] font-medium"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                            <circle cx="12" cy="12" r="4"/>
                            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                        </svg>
                        <span>Ikuti Instagram ({{ $instagramHandle }})</span>
                    </a>
                </div>
            </nav>
            </div>
        </div>
    </header>

    {{-- Main Content Area --}}
    <main id="konten-utama" tabindex="-1" class="relative z-10 flex-1 focus:outline-none">
        @yield('content')
    </main>

    {{-- Dynamic Editorial Footer (Dark iOS 26/27 Liquid Glass) --}}
    <footer data-surface="dark" class="public-footer-cv relative z-10 overflow-hidden bg-navy-950 text-white border-t border-white/10 py-10 sm:py-12">
        {{-- Ambient luminous orbs for iOS 26/27 Liquid Glass refraction --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="liquid-glass-orb liquid-glass-orb--navy -top-24 -left-16 h-72 w-72 opacity-65"></div>
            <div class="liquid-glass-orb liquid-glass-orb--gold -bottom-24 left-1/3 h-64 w-80 opacity-30"></div>
            <div class="liquid-glass-orb liquid-glass-orb--teal -top-20 -right-12 h-64 w-64 opacity-40"></div>
        </div>

        <div class="editorial-wrap relative z-10">
            <div class="liquid-glass-footer-panel ios-bevel-ring rounded-3xl p-7 sm:p-10 lg:p-12">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10 lg:gap-12">
                {{-- Column 1: Site Identity & Status Disclaimer --}}
                <div class="md:col-span-12 lg:col-span-5 space-y-4">
                    <div class="flex items-center gap-3.5">
                        <span class="shrink-0 inline-flex items-center justify-center rounded-2xl bg-white/92 backdrop-blur-md px-3.5 py-2.5 ring-1 ring-white/70 shadow-[0_8px_22px_-8px_rgba(2,8,18,0.55),inset_0_1px_0_rgba(255,255,255,1)]">
                            <img
                                src="{{ $publicLogoUrl }}"
                                @if ($publicLogoSrcset !== null)
                                    srcset="{{ $publicLogoSrcset }}"
                                    sizes="110px"
                                @endif
                                alt="Logo {{ $siteName }}"
                                width="109"
                                height="64"
                                loading="lazy"
                                decoding="async"
                                class="h-14 sm:h-16 w-auto max-w-[180px] object-contain"
                            >
                        </span>
                        <p class="font-editorial text-xl font-semibold leading-snug text-white">
                            {{ $siteName }}
                        </p>
                    </div>

                    @if ($siteTagline !== '')
                        <p class="text-[15px] text-white/80 leading-relaxed editorial-measure">
                            {{ $siteTagline }}
                        </p>
                    @endif

                    <div class="w-10 h-px bg-gold-light/80" aria-hidden="true"></div>

                    @if ($footerDisclaimer !== '')
                        <p class="text-[14px] text-white/75 leading-relaxed editorial-measure">
                            {{ $footerDisclaimer }}
                        </p>
                    @endif
                </div>

                {{-- Column 2: Quick Section Navigation --}}
                <div class="md:col-span-5 lg:col-span-3 space-y-4">
                    <h3 class="text-[14px] font-medium text-gold-light">Navigasi Portal</h3>
                    <nav aria-label="Navigasi footer">
                        <ul class="space-y-2 text-[15px]">
                            @foreach ($navItems as $item)
                                <li>
                                    <a
                                        href="{{ $item['href'] }}"
                                        @if ($item['active']) aria-current="page" @endif
                                        class="inline-flex items-center gap-2 rounded-full px-3 py-1 -mx-3 transition-colors duration-200 {{ $item['active'] ? 'bg-white/14 text-white font-medium shadow-[inset_0_1px_0_rgba(255,255,255,0.28)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                    >
                                        @if ($item['active'])
                                            <span class="h-1.5 w-1.5 rounded-full bg-gold-light" aria-hidden="true"></span>
                                        @endif
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                </div>

                {{-- Column 3: Official Instagram & Admin Contact --}}
                <div class="md:col-span-7 lg:col-span-4 space-y-4">
                    <h3 class="text-[14px] font-medium text-gold-light">Kanal Resmi &amp; Kontak</h3>

                    <ul class="space-y-3 text-[15px] text-white/85">
                        <li>
                            <a
                                href="{{ $instagramHref }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="group inline-flex items-center gap-3 text-white hover:text-gold-light transition-colors duration-150"
                            >
                                <span class="liquid-glass-footer-icon inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-gold-light group-hover:scale-105 transition-transform duration-200" aria-hidden="true">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                                        <circle cx="12" cy="12" r="4"/>
                                        <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                    </svg>
                                </span>
                                <span class="editorial-link">{{ $instagramHandle }}</span>
                            </a>
                        </li>

                        @if ($contactEmail !== '')
                            <li class="flex items-center gap-3">
                                <span class="liquid-glass-footer-icon inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-gold-light" aria-hidden="true">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6"/>
                                    </svg>
                                </span>
                                <a
                                    href="mailto:{{ $contactEmail }}"
                                    class="editorial-link text-white/85 hover:text-white break-all"
                                >
                                    {{ $contactEmail }}
                                </a>
                            </li>
                        @endif

                        @if ($contactWhatsapp !== '' && $contactWhatsappDigits !== '')
                            <li class="flex items-center gap-3">
                                <span class="liquid-glass-footer-icon inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-gold-light" aria-hidden="true">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>
                                    </svg>
                                </span>
                                <a
                                    href="https://wa.me/{{ $contactWhatsappDigits }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="editorial-link text-white/85 hover:text-white"
                                >
                                    {{ $contactWhatsapp }}
                                </a>
                            </li>
                        @endif

                        @if ($contactAddress !== '')
                            <li class="flex items-start gap-3 text-[14px] text-white/75 leading-relaxed">
                                <span class="liquid-glass-footer-icon inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-gold-light mt-0.5" aria-hidden="true">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.686 7-11a7 7 0 10-14 0c0 5.314 7 11 7 11z"/>
                                        <circle cx="12" cy="10" r="2.5"/>
                                    </svg>
                                </span>
                                <span class="pt-1">{{ $contactAddress }}</span>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            {{-- Bottom Legal & Copyright Row --}}
            <div class="mt-10 pt-6 border-t border-white/12 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[13px] text-white/70">
                <p>{{ $footerCopyright }}</p>
                <p>
                    Kanal resmi:
                    <a
                        href="{{ $instagramHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-white/90 hover:text-gold-light underline underline-offset-4 decoration-white/30 hover:decoration-gold-light transition-colors duration-150"
                    >
                        {{ $instagramHandle }}
                    </a>
                </p>
            </div>
            </div>
        </div>
    </footer>

    <x-toast />

    @stack('modals')
    @stack('scripts')
</body>
</html>
