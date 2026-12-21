@php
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

    $rateLimitSeconds = session('login_rate_limited_seconds');
    $passwordError = $errors->first('password');
    $hasPasswordError = is_string($passwordError) && trim($passwordError) !== '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0F243E">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk Admin | LPP Semarang</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-admin.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link id="admin-google-fonts" href="{{ $adminFontsHref }}" rel="stylesheet" media="print">
    <script @if (is_string($cspNonce) && $cspNonce !== '') nonce="{{ $cspNonce }}" @endif>(function(){var l=document.getElementById('admin-google-fonts');if(!l)return;var a=function(){l.media='all';};if(l.sheet){a();}else{l.addEventListener('load',a,{once:true});}})();</script>
    <noscript><link href="{{ $adminFontsHref }}" rel="stylesheet"></noscript>

    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-canvas-bg relative min-h-screen overflow-x-hidden text-ink-900 antialiased selection:bg-navy selection:text-white flex items-center justify-center p-4 sm:p-6">
    <a href="#login-main" class="skip-link">Lewati ke formulir masuk</a>

    {{-- Lapisan cahaya ambient daylight halus (tanpa warna neon/ungu) --}}
    <div class="admin-ambient-layer" aria-hidden="true">
        <span class="admin-ambient-pool admin-ambient-pool--navy"></span>
        <span class="admin-ambient-pool admin-ambient-pool--teal"></span>
        <span class="admin-ambient-pool admin-ambient-pool--gold"></span>
    </div>

    <div class="relative z-10 w-full max-w-[860px] space-y-5">
        {{-- Satu Shell Liquid Glass iOS 26/27 --}}
        <div class="admin-login-shell grid grid-cols-1 md:grid-cols-12 overflow-hidden">
            {{-- Panel Kiri (Dark Institutional Liquid Glass) --}}
            <aside
                data-surface="dark"
                class="admin-login-aside relative md:col-span-5 text-white p-7 sm:p-9 flex flex-col justify-between gap-8 border-b md:border-b-0 md:border-r border-white/[0.10]"
            >
                <div class="space-y-6">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="shrink-0 inline-flex h-11 w-11 items-center justify-center rounded-[14px] bg-white/95 p-1.5 shadow-[inset_0_1px_0_#fff,0_6px_16px_rgba(0,0,0,0.24)] ring-1 ring-white/40">
                            <img
                                src="{{ $adminLogoUrl }}"
                                alt="Logo {{ $siteName }}"
                                width="32"
                                height="32"
                                decoding="async"
                                class="h-full w-full object-contain"
                            >
                        </span>
                        <div class="min-w-0">
                            <p class="text-[14.5px] font-semibold text-white truncate leading-tight tracking-tight">LPP Semarang</p>
                            <p class="text-[11.5px] font-medium text-gold-light/95 leading-tight mt-0.5">Panel Admin</p>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <h2 class="font-editorial text-[24px] sm:text-[26px] font-semibold text-white leading-[1.2] tracking-tight">
                            Portal Manajemen Dokumentasi
                        </h2>
                        <p class="text-[13.5px] text-white/75 leading-relaxed">
                            Kelola album foto, highlight Instagram, galeri video karya, dan pengaturan portal dari satu panel terpusat.
                        </p>
                    </div>

                    <ul class="hidden md:block space-y-2.5 pt-2 text-[13px] text-white/82">
                        <li class="flex items-center gap-2.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold-light shrink-0" aria-hidden="true"></span>
                            <span>Konversi WebP &amp; kurasi izin tayang</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold-light shrink-0" aria-hidden="true"></span>
                            <span>Akses khusus administrator terdaftar</span>
                        </li>
                    </ul>
                </div>

                <p class="hidden md:block text-[11.5px] font-medium text-white/48">
                    {{ $siteName }}
                </p>
            </aside>

            {{-- Panel Kanan (Form Login Frosted Light Glass) --}}
            <main id="login-main" tabindex="-1" class="md:col-span-7 p-7 sm:p-9 lg:p-10 flex flex-col justify-center space-y-5 focus:outline-none">
                <div class="space-y-1">
                    <h1 class="font-editorial text-[25px] sm:text-[27px] font-semibold text-navy-950 leading-tight tracking-tight">
                        Masuk ke Panel Admin
                    </h1>
                    <p class="text-[13.5px] text-slate-600">
                        Masukkan email dan kata sandi administrator untuk melanjutkan.
                    </p>
                </div>

                @if (is_string(session('info')) && trim((string) session('info')) !== '')
                    <x-alert type="info" :dismissible="true">
                        {{ session('info') }}
                    </x-alert>
                @endif

                @if (is_string(session('success')) && trim((string) session('success')) !== '')
                    <x-alert type="success" :dismissible="true">
                        {{ session('success') }}
                    </x-alert>
                @endif

                @if ($rateLimitSeconds !== null)
                    <x-alert type="warning" title="Batas Percobaan Masuk Tercapai">
                        Demi keamanan akun, akses masuk ditangguhkan sementara. Silakan tunggu sekitar {{ (int) $rateLimitSeconds }} detik sebelum mencoba kembali.
                    </x-alert>
                @endif

                <form
                    method="POST"
                    action="{{ route('admin.login.store') }}"
                    x-data="{ submitting: false, showPassword: false }"
                    @submit="submitting = true"
                    class="space-y-4"
                >
                    @csrf

                    <x-form-input
                        name="email"
                        type="email"
                        label="Alamat Email"
                        placeholder="phermansah101@gmail.com"
                        autocomplete="username"
                        inputmode="email"
                        :required="true"
                        autofocus
                    />

                    {{-- Input Kata Sandi dengan Toggle Tampilkan/Sembunyikan yang Aksesibel --}}
                    <div class="space-y-1.5">
                        <label for="password" class="block text-[14px] font-medium text-ink-900">
                            <span>Kata Sandi</span>
                            <span class="text-danger ml-0.5" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib diisi)</span>
                        </label>

                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                type="password"
                                autocomplete="current-password"
                                required
                                aria-required="true"
                                @if ($hasPasswordError) aria-invalid="true" aria-describedby="password-error" @endif
                                placeholder="Masukkan kata sandi"
                                class="editorial-field pl-3.5 pr-12 py-2.5 text-base sm:text-[15px] placeholder:text-ink-muted/70"
                            >

                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-pressed="showPassword.toString()"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-[12px] text-slate-500 hover:text-navy-950 transition-colors cursor-pointer"
                            >
                                <svg x-show="!showPassword" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2.8 2.8 0 003.8 3.8M9.9 5.3A10 10 0 0112 5.5c6 0 9.5 6.5 9.5 6.5a16.8 16.8 0 01-3.1 4.1M6.5 7.4A16.5 16.5 0 002.5 12s3.5 6.5 9.5 6.5a9.6 9.6 0 003.1-.5"/>
                                </svg>
                            </button>
                        </div>

                        @if ($hasPasswordError)
                            <p id="password-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-danger leading-snug">
                                <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                                </svg>
                                <span>{{ $passwordError }}</span>
                            </p>
                        @endif
                    </div>

                    <label for="remember" class="inline-flex items-center gap-2.5 min-h-[40px] text-[14px] text-ink-700 cursor-pointer select-none">
                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            value="1"
                            @checked(old('remember'))
                            class="h-4 w-4 rounded border-border-strong text-navy focus:ring-navy/30"
                        >
                        <span>Ingat sesi di perangkat ini</span>
                    </label>

                    <x-button
                        type="submit"
                        variant="primary"
                        size="lg"
                        class="admin-btn-primary w-full"
                        x-bind:disabled="submitting"
                    >
                        <span x-show="!submitting">Masuk ke Panel Admin &rarr;</span>
                        <span x-show="submitting" x-cloak>Memverifikasi Kredensial...</span>
                    </x-button>
                </form>
            </main>
        </div>

        {{-- Tombol Kembali ke Website (Glass Capsule) --}}
        <div class="text-center">
            <a
                href="{{ url('/') }}"
                class="admin-glass-pill-btn inline-flex items-center gap-1.5 px-5 py-2 text-[13px] font-medium text-navy-900 whitespace-nowrap"
            >
                &larr; Kembali ke Website
            </a>
        </div>
    </div>
</body>
</html>
