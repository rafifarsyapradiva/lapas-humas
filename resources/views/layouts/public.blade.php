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

    $activeSocialLinks = ($socialLinks ?? collect())
        ->filter(static function ($item): bool {
            if (! is_object($item)) {
                return false;
            }

            $url = trim((string) ($item->url ?? ''));
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

            return (bool) ($item->is_active ?? false)
                && $url !== ''
                && in_array($scheme, ['http', 'https'], true);
        })
        ->values();

    $headerPrimarySocialLinks = $activeSocialLinks->take(5);
    $headerOverflowSocialLinks = $activeSocialLinks->slice(5)->values();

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
            document.documentElement.classList.add('m-reveal');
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

    {{-- Fixed Floating iOS 26/27 Liquid Glass Pill Navigation Bar (immune to scroll-lock & sticky quirks on Safari iOS) --}}
    <header
        x-data="editorialPublicNav()"
        @keydown.escape.window="close(true)"
        @resize.window="handleResize()"
        @orientationchange.window="handleResize()"
        @hashchange.window="close(false)"
        @editorial-mobile-nav-close.window="close(false)"
        :class="scrolled ? 'is-scrolled' : ''"
        class="editorial-header fixed top-0 inset-x-0 z-40 w-full"
    >
        {{-- Backdrop luar menu mobile untuk menutup dropdown saat area luar disentuh (tetap di bawah modal z-[100]) --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="close(false)"
            aria-hidden="true"
            class="lg:hidden fixed inset-0 z-0 bg-navy-950/20 pointer-events-auto touch-none overscroll-none"
        ></div>

        <div class="editorial-wrap relative z-10">
            <div class="editorial-nav-shell ios-liquid-refract ios-bevel-ring z-30">
                <div
                    class="editorial-scroll-progress"
                    :style="`transform: scaleX(${scrollProgress})`"
                    aria-hidden="true"
                ></div>
                <div class="editorial-nav-inner flex items-center justify-between gap-3 sm:gap-4 px-4 sm:px-5 lg:px-6">
                    {{-- Site Identity --}}
                    <a
                        href="{{ $homeHref }}"
                        class="group inline-flex items-center gap-2.5 sm:gap-3 min-w-0 max-w-[230px] sm:max-w-[320px] lg:max-w-[225px] xl:max-w-[360px] rounded-full"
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
                    <nav aria-label="Navigasi utama" class="editorial-nav-pill-group hidden lg:flex items-center gap-0.5 xl:gap-1">
                        @foreach ($navItems as $item)
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                class="editorial-nav-item whitespace-nowrap px-2.5 xl:px-3.5 py-2 rounded-full text-[13.5px] xl:text-[14px] font-medium {{ $item['active'] ? 'is-active text-navy-900' : 'text-ink-700 hover:text-navy-900' }}"
                            >
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    {{-- Right Actions (Dynamic Social Icons + Mobile Hamburger) --}}
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($activeSocialLinks->isNotEmpty())
                            <div
                                aria-label="Tautan media sosial resmi"
                                class="hidden sm:inline-flex items-center gap-1 rounded-full bg-white/55 border border-navy-900/10 p-1 shadow-[inset_0_1px_0_rgba(255,255,255,0.88),0_4px_12px_-6px_rgba(15,36,62,0.14)] whitespace-nowrap"
                            >
                                @foreach ($headerPrimarySocialLinks as $socialLink)
                                    @php
                                        $socialLabel = trim((string) $socialLink->label);
                                        $socialHandle = trim((string) ($socialLink->handle ?? ''));
                                        $socialAria = $socialHandle !== ''
                                            ? "{$socialLabel} ({$socialHandle}) — buka di tab baru"
                                            : "{$socialLabel} — buka di tab baru";
                                    @endphp
                                    <a
                                        href="{{ $socialLink->url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="{{ $socialHandle !== '' ? "{$socialLabel} · {$socialHandle}" : $socialLabel }}"
                                        aria-label="{{ $socialAria }}"
                                        class="inline-flex h-8 w-8 xl:h-9 xl:w-9 shrink-0 items-center justify-center rounded-full text-navy-900 hover:bg-navy hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy transition-colors duration-150"
                                    >
                                        <x-social-icon :platform="$socialLink->platform" class="h-4 w-4" />
                                    </a>
                                @endforeach

                                @if ($headerOverflowSocialLinks->isNotEmpty())
                                    <button
                                        type="button"
                                        @click.stop="socialPopoverOpen = !socialPopoverOpen"
                                        :aria-expanded="socialPopoverOpen.toString()"
                                        aria-controls="public-social-overflow-popover"
                                        aria-label="Tampilkan {{ $headerOverflowSocialLinks->count() }} media sosial lainnya"
                                        class="inline-flex h-8 xl:h-9 px-2.5 shrink-0 items-center justify-center rounded-full text-[12px] font-semibold text-navy-900 bg-navy-900/6 hover:bg-navy hover:text-white transition-colors duration-150 cursor-pointer"
                                    >
                                        +{{ $headerOverflowSocialLinks->count() }}
                                    </button>
                                @endif
                            </div>
                        @endif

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

            {{-- Desktop Overflow Social Links Popover (di luar .editorial-nav-shell agar tidak terpotong overflow-hidden) --}}
            @if ($headerOverflowSocialLinks->isNotEmpty())
                <div
                    id="public-social-overflow-popover"
                    x-show="socialPopoverOpen"
                    x-cloak
                    @click.outside="socialPopoverOpen = false"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                    class="hidden sm:block absolute right-0 top-full mt-2 w-64 rounded-2xl bg-white/95 backdrop-blur-xl border border-navy-900/12 p-2 shadow-[0_18px_40px_-14px_rgba(15,36,62,0.28)] z-40"
                >
                    <p class="px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                        Kanal Media Sosial Lainnya
                    </p>
                    <ul class="space-y-1">
                        @foreach ($headerOverflowSocialLinks as $overflowLink)
                            @php
                                $overflowLabel = trim((string) $overflowLink->label);
                                $overflowHandle = trim((string) ($overflowLink->handle ?? ''));
                            @endphp
                            <li>
                                <a
                                    href="{{ $overflowLink->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    @click="socialPopoverOpen = false"
                                    class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-[13px] font-medium text-navy-900 hover:bg-navy-50 transition-colors"
                                >
                                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-navy-900/6 text-navy-900">
                                        <x-social-icon :platform="$overflowLink->platform" class="h-3.5 w-3.5" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate">{{ $overflowLabel }}</span>
                                        @if ($overflowHandle !== '')
                                            <span class="block text-[11.5px] text-ink-muted truncate">{{ $overflowHandle }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Mobile Navigation Drawer (Floating iOS Liquid Glass Sheet, mengembang ke bawah di bawah header) --}}
            <div
                id="public-mobile-nav"
                x-ref="mobileDrawer"
                x-show="mobileMenuOpen"
                x-cloak
                x-transition:enter="transition-[opacity,transform] ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition-[opacity,transform] ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-1.5"
                :aria-hidden="(!mobileMenuOpen).toString()"
                :inert="!mobileMenuOpen"
                class="editorial-mobile-drawer lg:hidden absolute inset-x-0 top-full mt-2.5 z-20 origin-top rounded-3xl"
            >
                <div class="editorial-mobile-drawer-glass ios-bevel-ring pointer-events-none absolute inset-0 rounded-3xl overflow-hidden" aria-hidden="true"></div>

                <nav x-ref="mobileDrawerScroll" aria-label="Navigasi seluler" class="editorial-mobile-drawer-scroll relative z-10 max-h-[calc(100dvh-6rem-env(safe-area-inset-top,0px))] overflow-y-auto overscroll-contain touch-pan-y rounded-3xl px-4 py-4">
                <ul class="space-y-1.5">
                    @foreach ($navItems as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @click="close(false)"
                                @if ($item['active']) aria-current="page" @endif
                                class="flex items-center justify-between min-h-[48px] px-4 rounded-2xl text-[15.5px] font-medium transition-colors duration-200 {{ $item['active'] ? 'bg-white/80 text-navy-900 shadow-[0_0_0_0.75px_rgba(255,255,255,0.95),0_4px_14px_-6px_rgba(15,36,62,0.18)]' : 'text-ink-700 hover:bg-white/50 hover:text-navy-900' }}"
                            >
                                <span>{{ $item['label'] }}</span>
                                @if ($item['active'])
                                    <span class="h-2 w-2 rounded-full bg-gold shadow-[0_0_8px_rgba(184,145,70,0.55)]" aria-hidden="true"></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($activeSocialLinks->isNotEmpty())
                    <div class="pt-3.5 mt-3.5 border-t border-navy-900/10 space-y-2.5">
                        <p class="px-1 text-[11.5px] font-semibold uppercase tracking-[0.06em] text-ink-muted">
                            Kanal Media Sosial Resmi
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($activeSocialLinks as $socialLink)
                                @php
                                    $socialLabel = trim((string) $socialLink->label);
                                    $socialHandle = trim((string) ($socialLink->handle ?? ''));
                                    $socialAria = $socialHandle !== ''
                                        ? "{$socialLabel} ({$socialHandle}) — buka di tab baru"
                                        : "{$socialLabel} — buka di tab baru";
                                @endphp
                                <a
                                    href="{{ $socialLink->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    @click="close(false)"
                                    aria-label="{{ $socialAria }}"
                                    class="flex items-center gap-3 min-h-[46px] px-3.5 py-2 rounded-2xl bg-white/70 border border-navy-900/10 text-navy-900 hover:bg-white shadow-[inset_0_1px_0_rgba(255,255,255,0.9),0_4px_12px_-6px_rgba(15,36,62,0.14)] transition-colors duration-150"
                                >
                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-navy text-white shadow-xs" aria-hidden="true">
                                        <x-social-icon :platform="$socialLink->platform" class="h-4 w-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[14px] font-semibold leading-tight text-navy-900 truncate">
                                            {{ $socialLabel }}
                                        </span>
                                        @if ($socialHandle !== '')
                                            <span class="block text-[12px] leading-tight text-ink-muted truncate mt-0.5">
                                                {{ $socialHandle }}
                                            </span>
                                        @endif
                                    </span>
                                    <svg class="h-3.5 w-3.5 shrink-0 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                    </svg>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </nav>
            </div>
        </div>
    </header>
    <div class="editorial-header-spacer shrink-0" aria-hidden="true"></div>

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
                        <span class="shrink-0 inline-flex items-center justify-center rounded-2xl bg-white/95 px-3.5 py-2.5 ring-1 ring-white/70 shadow-[0_8px_22px_-8px_rgba(2,8,18,0.55),inset_0_1px_0_rgba(255,255,255,1)]">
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
                        @foreach ($activeSocialLinks as $socialLink)
                            @php
                                $socialLabel = trim((string) $socialLink->label);
                                $socialHandle = trim((string) ($socialLink->handle ?? ''));
                                $socialAria = $socialHandle !== ''
                                    ? "{$socialLabel} ({$socialHandle}) — buka di tab baru"
                                    : "{$socialLabel} — buka di tab baru";
                            @endphp
                            <li>
                                <a
                                    href="{{ $socialLink->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="{{ $socialAria }}"
                                    class="group inline-flex items-center gap-3 text-white hover:text-gold-light transition-colors duration-150 min-w-0 max-w-full"
                                >
                                    <span class="liquid-glass-footer-icon inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-gold-light group-hover:scale-105 transition-transform duration-200" aria-hidden="true">
                                        <x-social-icon :platform="$socialLink->platform" class="h-4 w-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="editorial-link font-medium text-white group-hover:text-gold-light">{{ $socialLabel }}</span>
                                        @if ($socialHandle !== '')
                                            <span class="text-white/70 text-[13.5px] ml-1.5 break-all">{{ $socialHandle }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach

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
                @if ($activeSocialLinks->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        <span class="text-white/60">Kanal resmi:</span>
                        @foreach ($activeSocialLinks as $socialLink)
                            <a
                                href="{{ $socialLink->url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="{{ $socialLink->label }} — buka di tab baru"
                                class="inline-flex items-center gap-1.5 text-white/90 hover:text-gold-light underline underline-offset-4 decoration-white/30 hover:decoration-gold-light transition-colors duration-150"
                            >
                                <x-social-icon :platform="$socialLink->platform" class="h-3.5 w-3.5 shrink-0" />
                                <span>{{ $socialLink->label }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
            </div>
        </div>
    </footer>

    <x-toast />

    @stack('modals')
    @stack('scripts')
</body>
</html>
