@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Vite;

    $siteName = trim((string) site_setting('site_name', 'Portal Dokumentasi Lapas Perempuan Semarang'));
    if ($siteName === '') {
        $siteName = 'Portal Dokumentasi Lapas Perempuan Semarang';
    }

    $customLogoPath = trim((string) site_setting('site_logo_path', ''));
    $adminLogoUrl = $customLogoPath !== ''
        ? site_logo_url()
        : asset('images/logo-lapas-perempuan-admin.webp');
    $cspNonce = Vite::cspNonce();
    $adminFontsHref = 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap';

    $pageTitle = html_entity_decode(
        trim((string) $__env->yieldContent('page_title', 'Dashboard')),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );
    if ($pageTitle === '') {
        $pageTitle = 'Dashboard';
    }

    $adminUser = auth()->user();
    $adminName = trim((string) ($adminUser?->name ?? 'Administrator'));
    if ($adminName === '') {
        $adminName = 'Administrator';
    }

    $nameParts = preg_split('/\s+/', $adminName) ?: [];
    $adminInitials = strtoupper(
        mb_substr($nameParts[0] ?? 'A', 0, 1) .
        (isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : '')
    );

    $resolveAdminHref = static function (string $routeName, string $fallbackPath): string {
        return Route::has($routeName) ? route($routeName) : url($fallbackPath);
    };

    $profileHref = $resolveAdminHref('admin.profile.edit', '/admin/profile');
    $logoutAction = $resolveAdminHref('admin.logout', '/admin/logout');

    $navGroups = [
        [
            'label' => 'Ringkasan',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'href' => $resolveAdminHref('admin.dashboard', '/admin/dashboard'),
                    'active' => request()->is('admin') || request()->is('admin/dashboard'),
                    'icon' => 'dashboard',
                ],
            ],
        ],
        [
            'label' => 'Manajemen Konten',
            'items' => [
                [
                    'label' => 'Kategori Kegiatan',
                    'href' => $resolveAdminHref('admin.categories.index', '/admin/categories'),
                    'active' => request()->is('admin/categories') || request()->is('admin/categories/*'),
                    'icon' => 'categories',
                ],
                [
                    'label' => 'Album & Foto',
                    'href' => $resolveAdminHref('admin.albums.index', '/admin/albums'),
                    'active' => request()->is('admin/albums') || request()->is('admin/albums/*'),
                    'icon' => 'albums',
                ],
                [
                    'label' => 'Highlight Instagram',
                    'href' => $resolveAdminHref('admin.instagram.index', '/admin/instagram'),
                    'active' => request()->is('admin/instagram') || request()->is('admin/instagram/*'),
                    'icon' => 'instagram',
                ],
                [
                    'label' => 'Galeri Video',
                    'href' => $resolveAdminHref('admin.videos.index', '/admin/videos'),
                    'active' => request()->is('admin/videos') || request()->is('admin/videos/*'),
                    'icon' => 'videos',
                ],
                [
                    'label' => 'Media Sosial',
                    'href' => $resolveAdminHref('admin.social-links.index', '/admin/social-links'),
                    'active' => request()->is('admin/social-links') || request()->is('admin/social-links/*'),
                    'icon' => 'social',
                ],
            ],
        ],
        [
            'label' => 'Konfigurasi',
            'items' => [
                [
                    'label' => 'Pengaturan Situs',
                    'href' => $resolveAdminHref('admin.settings.edit', '/admin/settings'),
                    'active' => request()->is('admin/settings') || request()->is('admin/settings/*'),
                    'icon' => 'settings',
                ],
                [
                    'label' => 'Profil Admin',
                    'href' => $profileHref,
                    'active' => request()->is('admin/profile') || request()->is('admin/profile/*'),
                    'icon' => 'profile',
                ],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0F243E">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }} | Admin LPP Semarang</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-admin.png') }}">

    {{-- Typography: Plus Jakarta Sans (non-render-blocking, CSP-nonce safe) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link id="admin-google-fonts" href="{{ $adminFontsHref }}" rel="stylesheet" media="print">
    <script @if (is_string($cspNonce) && $cspNonce !== '') nonce="{{ $cspNonce }}" @endif>(function(){var l=document.getElementById('admin-google-fonts');if(!l)return;var a=function(){l.media='all';};if(l.sheet){a();}else{l.addEventListener('load',a,{once:true});}})();</script>
    <noscript><link href="{{ $adminFontsHref }}" rel="stylesheet"></noscript>

    @vite(['resources/css/admin.css', 'resources/js/admin.js'])

    @stack('head')
</head>
<body class="admin-canvas-bg relative min-h-screen overflow-x-hidden text-ink-900 antialiased selection:bg-navy selection:text-white">
    <a href="#admin-main-content" class="skip-link">Lewati ke konten utama</a>

    {{-- Lapisan cahaya ambient halus di belakang kaca (tanpa warna neon/ungu) --}}
    <div class="admin-ambient-layer" aria-hidden="true">
        <span class="admin-ambient-pool admin-ambient-pool--navy"></span>
        <span class="admin-ambient-pool admin-ambient-pool--teal"></span>
        <span class="admin-ambient-pool admin-ambient-pool--gold"></span>
    </div>

    <div
        x-data="editorialAdminShell"
        @keydown.escape.window="close(true)"
        @resize.window.passive="handleResize()"
        class="relative z-10 min-h-screen flex"
    >
        {{-- Mobile / Tablet Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-120"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="close(true)"
            class="fixed inset-0 z-40 bg-slate-950/35 backdrop-blur-md lg:hidden"
            aria-hidden="true"
        ></div>

        {{-- Floating Institutional Liquid Glass Sidebar --}}
        <aside
            id="admin-sidebar"
            data-surface="dark"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-[calc(100%+1rem)] lg:translate-x-0'"
            class="admin-glass-sidebar fixed inset-y-3 left-3 z-50 w-[256px] rounded-[26px] text-white flex flex-col overflow-hidden transition-transform duration-200 ease-out lg:z-30"
        >
            {{-- Sidebar Header --}}
            <div class="h-16 px-4 flex items-center justify-between gap-2.5 border-b border-white/[0.10] shrink-0">
                <a
                    href="{{ $resolveAdminHref('admin.dashboard', '/admin/dashboard') }}"
                    class="flex items-center gap-3 min-w-0 group"
                    title="{{ $siteName }}"
                >
                    <span class="shrink-0 inline-flex h-9 w-9 items-center justify-center rounded-[12px] bg-white/95 p-1 shadow-[inset_0_1px_0_#fff,0_4px_12px_rgba(0,0,0,0.22)] ring-1 ring-white/40">
                        <img
                            src="{{ $adminLogoUrl }}"
                            alt="Logo {{ $siteName }}"
                            width="28"
                            height="28"
                            decoding="async"
                            class="h-full w-full object-contain"
                        >
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[14px] font-semibold text-white truncate leading-tight tracking-tight">LPP Semarang</span>
                        <span class="block text-[11px] font-medium text-gold-light/95 leading-tight mt-0.5">Panel Admin</span>
                    </span>
                </a>

                <button
                    x-ref="closeSidebarButton"
                    type="button"
                    @click="close(true)"
                    aria-label="Tutup menu sidebar"
                    class="lg:hidden inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/12 text-slate-100 hover:bg-white/22 hover:text-white transition-colors"
                >
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>

            {{-- Sidebar Navigation --}}
            <nav aria-label="Menu panel admin" class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="px-3.5 mb-1.5 text-[10.5px] font-semibold uppercase tracking-wider text-white/45">
                            {{ $group['label'] }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($group['items'] as $item)
                                <li>
                                    <a
                                        href="{{ $item['href'] }}"
                                        @if ($item['active']) aria-current="page" @endif
                                        @click="close(false)"
                                        class="admin-nav-link {{ $item['active'] ? 'is-active' : '' }}"
                                    >
                                        @switch($item['icon'])
                                            @case('dashboard')
                                                <svg class="h-[17px] w-[17px] shrink-0 {{ $item['active'] ? 'text-gold-light' : 'text-white/62' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <rect x="3" y="3" width="8" height="8" rx="1.5"/>
                                                    <rect x="13" y="3" width="8" height="5" rx="1.5"/>
                                                    <rect x="13" y="10" width="8" height="11" rx="1.5"/>
                                                    <rect x="3" y="13" width="8" height="8" rx="1.5"/>
                                                </svg>
                                                @break

                                            @case('categories')
                                                <svg class="h-[17px] w-[17px] shrink-0 {{ $item['active'] ? 'text-gold-light' : 'text-white/62' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h14"/>
                                                    <circle cx="18" cy="12" r="2"/>
                                                </svg>
                                                @break

                                            @case('albums')
                                                <svg class="h-[17px] w-[17px] shrink-0 {{ $item['active'] ? 'text-gold-light' : 'text-white/62' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                    <circle cx="8.5" cy="10" r="1.5"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                                </svg>
                                                @break

                                            @case('instagram')
                                                <svg class="h-[17px] w-[17px] shrink-0 {{ $item['active'] ? 'text-gold-light' : 'text-white/62' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <rect x="3" y="3" width="18" height="18" rx="5"/>
                                                    <circle cx="12" cy="12" r="4"/>
                                                    <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                                </svg>
                                                @break

                                            @case('videos')
                                                <svg class="h-[17px] w-[17px] shrink-0 {{ $item['active'] ? 'text-gold-light' : 'text-white/62' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                                                </svg>
                                                @break

                                            @case('social')
                                                <svg class="h-[17px] w-[17px] shrink-0 {{ $item['active'] ? 'text-gold-light' : 'text-white/62' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <circle cx="18" cy="5" r="3"/>
                                                    <circle cx="6" cy="12" r="3"/>
                                                    <circle cx="18" cy="19" r="3"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.59 13.51l6.83 3.98M15.41 6.51l-6.82 3.98"/>
                                                </svg>
                                                @break

                                            @case('settings')
                                                <svg class="h-[17px] w-[17px] shrink-0 {{ $item['active'] ? 'text-gold-light' : 'text-white/62' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="3"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 11-4 0v-.09a1.65 1.65 0 00-1-1.51 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 110-4h.09a1.65 1.65 0 001.51-1 1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 112.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 114 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 112.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 110 4h-.09a1.65 1.65 0 00-1.51 1z"/>
                                                </svg>
                                                @break

                                            @case('profile')
                                                <svg class="h-[17px] w-[17px] shrink-0 {{ $item['active'] ? 'text-gold-light' : 'text-white/62' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                    <circle cx="12" cy="8" r="4"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 20a7 7 0 0114 0"/>
                                                </svg>
                                                @break
                                        @endswitch

                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            {{-- Sidebar Footer Actions --}}
            <div class="p-3 border-t border-white/[0.10] space-y-1.5 shrink-0 bg-white/[0.03]">
                <a
                    href="{{ url('/') }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="admin-sidebar-footer-btn flex items-center justify-between gap-2 min-h-[40px] px-3.5 rounded-full text-[13px] font-medium text-white/90 hover:text-white"
                >
                    <span class="inline-flex items-center gap-2.5 truncate">
                        <svg class="h-4 w-4 shrink-0 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.6 9h16.8M3.6 15h16.8M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/>
                        </svg>
                        <span class="truncate">Lihat Website Publik</span>
                    </span>
                    <svg class="h-3.5 w-3.5 shrink-0 text-white/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5M10 14L19 5M19 13v5a1 1 0 01-1 1H6a1 1 0 01-1-1V6a1 1 0 011-1h5"/>
                    </svg>
                </a>

                <form method="POST" action="{{ $logoutAction }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-2.5 min-h-[40px] px-3.5 rounded-full text-[13px] font-medium text-white/74 hover:bg-red-500/22 hover:text-red-50 transition-colors duration-150 text-left cursor-pointer"
                    >
                        <svg class="h-4 w-4 shrink-0 text-white/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Content Column --}}
        <div class="flex-1 min-w-0 flex flex-col lg:pl-[280px]">
            {{-- Floating Liquid Glass Capsule Topbar --}}
            <div class="sticky top-3 z-20 px-4 sm:px-6 lg:px-8 pt-3">
                <header class="admin-glass-topbar h-[62px] overflow-hidden">
                    <div class="h-full px-4 sm:px-5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <button
                                x-ref="sidebarToggle"
                                type="button"
                                @click="open()"
                                :aria-expanded="sidebarOpen.toString()"
                                aria-controls="admin-sidebar"
                                aria-label="Buka menu sidebar"
                                class="admin-glass-pill-btn lg:hidden inline-flex h-9 w-9 shrink-0 items-center justify-center text-navy-900"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                                </svg>
                            </button>

                            <div class="min-w-0">
                                <h1 class="font-editorial text-[18px] sm:text-[19.5px] font-semibold text-navy-950 leading-tight truncate tracking-tight">
                                    {{ $pageTitle }}
                                </h1>
                                @hasSection('page_subtitle')
                                    <p class="hidden sm:block text-[12px] text-slate-600/90 truncate leading-tight mt-0.5">
                                        @yield('page_subtitle')
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                            @hasSection('header_actions')
                                <div class="hidden sm:flex items-center gap-2">
                                    @yield('header_actions')
                                </div>
                                <span class="hidden sm:block h-5 w-px bg-navy-900/12" aria-hidden="true"></span>
                            @endif

                            <a
                                href="{{ $profileHref }}"
                                class="admin-glass-pill-btn inline-flex items-center gap-2 min-h-[38px] pl-1.5 pr-3.5"
                                title="Buka profil admin"
                            >
                                <span
                                    class="inline-flex h-6.5 w-6.5 shrink-0 items-center justify-center rounded-full bg-navy-900 text-white text-[11px] font-semibold shadow-[inset_0_1px_0_rgba(255,255,255,0.35)]"
                                    aria-hidden="true"
                                >
                                    {{ $adminInitials }}
                                </span>
                                <span class="hidden md:block text-[13px] font-medium text-navy-950 leading-tight truncate max-w-[150px]">
                                    {{ $adminName }}
                                </span>
                            </a>
                        </div>
                    </div>
                </header>
            </div>

            {{-- Mobile Page Header Actions (if defined) --}}
            @hasSection('header_actions')
                <div class="sm:hidden px-4 pt-4 flex flex-wrap items-center gap-2">
                    @yield('header_actions')
                </div>
            @endif

            {{-- Main Workspace --}}
            <main id="admin-main-content" tabindex="-1" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 focus:outline-none">
                <div class="max-w-[1380px] mx-auto">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <x-toast />

    @stack('modals')
    @stack('scripts')
</body>
</html>
