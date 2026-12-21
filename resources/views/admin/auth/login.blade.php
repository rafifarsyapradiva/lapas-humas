@php
    $siteName = trim((string) site_setting('site_name', 'Portal Dokumentasi Lapas Perempuan Semarang'));
    if ($siteName === '') {
        $siteName = 'Portal Dokumentasi Lapas Perempuan Semarang';
    }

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

    <title>Masuk Panel Admin — {{ $siteName }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-lapas-perempuan.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-x-hidden bg-gradient-to-br from-[#e8eef7] via-[#f5f3ee] to-[#dce7f5] text-ink-900 antialiased selection:bg-navy selection:text-white flex items-center justify-center p-4 sm:p-6">
    <a href="#login-main" class="skip-link">Lewati ke formulir masuk</a>

    {{-- Ambient Liquid Glow Orbs --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-24 -left-20 h-96 w-96 rounded-full bg-[#1e4b85]/25 blur-[90px]"></div>
        <div class="absolute top-1/3 -right-24 h-80 w-80 rounded-full bg-[#c9a35b]/25 blur-[85px]"></div>
        <div class="absolute -bottom-28 left-1/3 h-96 w-96 rounded-full bg-[#0f243e]/20 blur-[100px]"></div>
    </div>

    <div class="relative z-10 w-full max-w-[860px] space-y-5">
        {{-- Satu Kotak Liquid Glass --}}
        <div class="grid grid-cols-1 md:grid-cols-12 overflow-hidden rounded-[28px] border border-white/70 bg-white/55 backdrop-blur-2xl backdrop-saturate-150 shadow-[0_24px_60px_-15px_rgba(9,24,41,0.28)] ring-1 ring-inset ring-white/50">
            {{-- Panel Kiri (Dark Liquid Glass) --}}
            <aside
                data-surface="dark"
                class="relative md:col-span-5 bg-gradient-to-br from-[#0f243e]/90 via-[#153257]/85 to-[#0b1b30]/95 backdrop-blur-xl text-white p-7 sm:p-9 flex flex-col justify-between gap-6 border-b md:border-b-0 md:border-r border-white/15"
            >
                <div class="space-y-5">
                    <div class="inline-flex items-center gap-2.5 rounded-full bg-white/12 border border-white/25 backdrop-blur-md px-3.5 py-1.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.25)]">
                        <span class="inline-flex items-center justify-center rounded-full bg-white p-1">
                            <img
                                src="{{ site_logo_url() }}"
                                alt="Logo {{ $siteName }}"
                                class="h-5 w-auto object-contain"
                            >
                        </span>
                        <span class="text-[11px] font-semibold tracking-wider uppercase text-white/90">Panel Admin CMS</span>
                    </div>

                    <div class="space-y-2.5">
                        <h2 class="font-editorial text-[26px] sm:text-[28px] font-semibold text-white leading-[1.16] tracking-tight">
                            Portal Manajemen Administrator
                        </h2>
                        <p class="text-[13.5px] text-white/75 leading-relaxed">
                            Kelola album foto kegiatan, galeri video karya, dan tampilan portal publik dari satu sistem terpusat.
                        </p>
                    </div>

                    <ul class="hidden md:block space-y-2.5 pt-2 text-[13px] text-white/85">
                        <li class="flex items-center gap-2.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold-light shrink-0" aria-hidden="true"></span>
                            <span>Arsip WebP &amp; kurasi draft tayang</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold-light shrink-0" aria-hidden="true"></span>
                            <span>Akses privat administrator</span>
                        </li>
                    </ul>
                </div>

                <p class="hidden md:block text-[11px] font-medium tracking-wide text-white/50">
                    {{ $siteName }}
                </p>
            </aside>

            {{-- Panel Kanan (Form Login Frosted Glass) --}}
            <main id="login-main" tabindex="-1" class="md:col-span-7 p-7 sm:p-9 lg:p-10 flex flex-col justify-center space-y-5 focus:outline-none">
                <div class="space-y-1">
                    <h1 class="font-editorial text-[26px] sm:text-[28px] font-semibold text-navy-950 leading-tight tracking-tight">
                        Masuk ke Panel Admin
                    </h1>
                    <p class="text-[13.5px] text-ink-muted">
                        Gunakan akun administrator terdaftar untuk melanjutkan.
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
                        placeholder="admin@lapas-humas.local"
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
                                class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-md text-ink-muted hover:text-navy-900 cursor-pointer"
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
                        class="w-full"
                        x-bind:disabled="submitting"
                    >
                        <span x-show="!submitting">Masuk ke Panel Admin &rarr;</span>
                        <span x-show="submitting" x-cloak>Memverifikasi Kredensial...</span>
                    </x-button>
                </form>
            </main>
        </div>

        {{-- Tombol Kembali ke Website (Glass Pill) --}}
        <div class="text-center">
            <a
                href="{{ url('/') }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-white/75 bg-white/55 backdrop-blur-xl px-5 py-2 text-[13px] font-medium text-navy-900 shadow-[0_8px_24px_-6px_rgba(9,24,41,0.18)] ring-1 ring-inset ring-white/50 hover:bg-white/75 transition-all whitespace-nowrap"
            >
                &larr; Kembali ke Website
            </a>
        </div>
    </div>
</body>
</html>
