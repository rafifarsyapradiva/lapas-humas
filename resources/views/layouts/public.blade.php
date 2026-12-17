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

    $isHome = request()->is('/');
    $isGallery = request()->is('galeri') || request()->is('galeri/*');

    $navItems = [
        [
            'label' => 'Beranda',
            'href' => $isHome ? '#beranda' : url('/#beranda'),
            'active' => $isHome,
        ],
        [
            'label' => 'Foto Acara',
            'href' => $isHome ? '#foto-acara' : url('/#foto-acara'),
            'active' => $isGallery,
        ],
        [
            'label' => 'Instagram',
            'href' => $isHome ? '#instagram' : url('/#instagram'),
            'active' => false,
        ],
        [
            'label' => 'Video',
            'href' => $isHome ? '#video' : url('/#video'),
            'active' => false,
        ],
        [
            'label' => 'Tentang',
            'href' => $isHome ? '#tentang' : url('/#tentang'),
            'active' => false,
        ],
    ];

    $galleryArchiveHref = Route::has('gallery.index') ? route('gallery.index') : url('/galeri');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#F8F7F4">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    @if ($pageDescription !== '')
        <meta name="description" content="{{ $pageDescription }}">
    @endif
    <meta name="robots" content="{{ $metaRobots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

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

    {{-- Editorial Typography: Newsreader (Display Serif) + Hanken Grotesk (UI & Body) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,400..600;1,6..72,400&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if (is_string($cspNonce) && $cspNonce !== '')
        <script nonce="{{ $cspNonce }}">
    @else
        <script>
    @endif
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('m-enter');
            window.setTimeout(function () {
                document.documentElement.classList.add('m-enter-done');
            }, 700);
        }
    </script>

    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-warm-paper text-ink-900 antialiased selection:bg-navy selection:text-white">
    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>

    {{-- Sticky Public Navigation Bar (Flat opaque ground, 1px hairline border) --}}
    <header
        x-data="editorialPublicNav(@js($isHome))"
        @keydown.escape.window="close(true)"
        @resize.window="handleResize()"
        @hashchange.window="syncHash()"
        class="sticky top-0 z-40 w-full bg-surface border-b border-hairline"
    >
        <div class="editorial-wrap h-[72px] flex items-center justify-between gap-4">
            {{-- Site Identity --}}
            <a
                href="{{ url('/') }}"
                class="group inline-flex items-center gap-3 min-w-0 max-w-[250px] sm:max-w-[340px] lg:max-w-[280px] xl:max-w-[460px] rounded-sm"
            >
                <span
                    class="shrink-0 inline-flex h-9 w-9 items-center justify-center rounded-md bg-navy text-white border border-navy-800"
                    aria-hidden="true"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <rect x="3.75" y="5.75" width="16.5" height="12.5" rx="2" stroke="#C6A15B"/>
                        <circle cx="12" cy="12" r="2.75" stroke="#FFFFFF"/>
                        <path d="M8.5 5.75L9.75 4H14.25L15.5 5.75" stroke="#C6A15B" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="min-w-0">
                    <span class="block font-editorial text-[16px] sm:text-[17px] font-medium leading-tight text-navy-900 group-hover:text-navy-700 truncate">
                        {{ $siteName }}
                    </span>
                    @if ($siteTagline !== '')
                        <span class="hidden xl:block text-[13px] leading-tight text-ink-muted truncate mt-0.5">
                            {{ $siteTagline }}
                        </span>
                    @endif
                </span>
            </a>

            {{-- Desktop Navigation --}}
            <nav aria-label="Navigasi utama" class="hidden lg:flex items-center gap-5 xl:gap-7">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['href'] }}"
                        @if ($item['active']) aria-current="page" @endif
                        @if ($isHome)
                            @click="setActiveSection('{{ $item['href'] }}')"
                            :aria-current="activeSection === '{{ $item['href'] }}' ? 'page' : false"
                            :class="activeSection === '{{ $item['href'] }}' ? 'text-navy-900' : 'text-ink-700 hover:text-navy-900'"
                        @endif
                        class="editorial-link whitespace-nowrap py-1 text-[15px] font-medium {{ $item['active'] ? 'text-navy-900' : 'text-ink-700 hover:text-navy-900' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            {{-- Right Actions (Instagram CTA + Mobile Hamburger) --}}
            <div class="flex items-center gap-2.5 shrink-0">
                <a
                    href="{{ $instagramHref }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-editorial hidden sm:inline-flex items-center justify-center gap-2 h-11 px-4 rounded-md bg-navy text-white text-[14px] font-medium border border-navy hover:bg-navy-800 whitespace-nowrap"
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
                    class="btn-editorial lg:hidden inline-flex h-11 w-11 items-center justify-center rounded-md border border-hairline bg-surface text-navy-900 hover:bg-warm-stone hover:border-border-strong"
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

        {{-- Mobile Navigation Drawer --}}
        <div
            id="public-mobile-nav"
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-1.5"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-120"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1.5"
            class="lg:hidden border-t border-hairline bg-surface max-h-[calc(100svh-var(--nav-height))] overflow-y-auto"
        >
            <nav aria-label="Navigasi seluler" class="editorial-wrap py-4">
                <ul class="divide-y divide-hairline">
                    @foreach ($navItems as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @click="setActiveSection('{{ $item['href'] }}'); close(false)"
                                @if ($item['active']) aria-current="page" @endif
                                @if ($isHome)
                                    :aria-current="activeSection === '{{ $item['href'] }}' ? 'page' : false"
                                    :class="activeSection === '{{ $item['href'] }}' ? 'text-navy-900' : 'text-ink-700 hover:text-navy-900'"
                                @endif
                                class="flex items-center justify-between min-h-[52px] text-[16px] font-medium {{ $item['active'] ? 'text-navy-900' : 'text-ink-700 hover:text-navy-900' }}"
                            >
                                <span>{{ $item['label'] }}</span>
                                @if ($isHome)
                                    <span
                                        x-show="activeSection === '{{ $item['href'] }}'"
                                        @if (! $item['active']) x-cloak @endif
                                        class="h-2 w-2 rounded-full bg-gold"
                                        aria-hidden="true"
                                    ></span>
                                @elseif ($item['active'])
                                    <span class="h-2 w-2 rounded-full bg-gold" aria-hidden="true"></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="pt-4 mt-2 border-t border-hairline">
                    <a
                        href="{{ $instagramHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="close(false)"
                        class="btn-editorial inline-flex w-full items-center justify-center gap-2 min-h-[48px] px-5 py-2.5 text-center rounded-md bg-navy text-white text-[15px] font-medium border border-navy hover:bg-navy-800"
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
    </header>

    {{-- Main Content Area --}}
    <main id="konten-utama" tabindex="-1" class="flex-1 focus:outline-none">
        @yield('content')
    </main>

    {{-- Dynamic Editorial Footer --}}
    <footer data-surface="dark" class="bg-navy-950 text-white border-t border-white/10">
        <div class="editorial-wrap py-14 sm:py-16">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10 lg:gap-12">
                {{-- Column 1: Site Identity & Status Disclaimer --}}
                <div class="md:col-span-12 lg:col-span-5 space-y-4">
                    <div class="flex items-center gap-3">
                        <span
                            class="shrink-0 inline-flex h-9 w-9 items-center justify-center rounded-md bg-navy-900 border border-white/15"
                            aria-hidden="true"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <rect x="3.75" y="5.75" width="16.5" height="12.5" rx="2" stroke="#C6A15B"/>
                                <circle cx="12" cy="12" r="2.75" stroke="#FFFFFF"/>
                                <path d="M8.5 5.75L9.75 4H14.25L15.5 5.75" stroke="#C6A15B" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        <p class="font-editorial text-xl font-medium leading-snug text-white">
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
                        <ul class="space-y-2.5 text-[15px]">
                            @foreach ($navItems as $item)
                                <li>
                                    <a
                                        href="{{ $item['href'] }}"
                                        class="editorial-link text-white/85 hover:text-white py-0.5"
                                    >
                                        {{ $item['label'] }}
                                    </a>
                                </li>
                            @endforeach
                            <li>
                                <a
                                    href="{{ $galleryArchiveHref }}"
                                    class="editorial-link text-white/85 hover:text-white py-0.5"
                                >
                                    Arsip Galeri Foto
                                </a>
                            </li>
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
                                class="inline-flex items-center gap-2.5 text-white hover:text-gold-light transition-colors duration-150"
                            >
                                <svg class="h-4 w-4 shrink-0 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="5"/>
                                    <circle cx="12" cy="12" r="4"/>
                                    <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                </svg>
                                <span class="editorial-link">{{ $instagramHandle }}</span>
                            </a>
                        </li>

                        @if ($contactEmail !== '')
                            <li class="flex items-start gap-2.5">
                                <svg class="h-4 w-4 shrink-0 text-gold-light mt-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6"/>
                                </svg>
                                <a
                                    href="mailto:{{ $contactEmail }}"
                                    class="editorial-link text-white/85 hover:text-white break-all"
                                >
                                    {{ $contactEmail }}
                                </a>
                            </li>
                        @endif

                        @if ($contactWhatsapp !== '' && $contactWhatsappDigits !== '')
                            <li class="flex items-start gap-2.5">
                                <svg class="h-4 w-4 shrink-0 text-gold-light mt-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>
                                </svg>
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
                            <li class="flex items-start gap-2.5 text-[14px] text-white/75 leading-relaxed">
                                <svg class="h-4 w-4 shrink-0 text-gold-light mt-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.686 7-11a7 7 0 10-14 0c0 5.314 7 11 7 11z"/>
                                    <circle cx="12" cy="10" r="2.5"/>
                                </svg>
                                <span>{{ $contactAddress }}</span>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            {{-- Bottom Legal & Copyright Row --}}
            <div class="mt-12 pt-6 border-t border-white/10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[13px] text-white/70">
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
    </footer>

    <x-toast />

    @stack('modals')
    @stack('scripts')
</body>
</html>
