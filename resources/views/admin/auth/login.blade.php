@php
    $siteName = trim((string) site_setting('site_name', 'Portal Dokumentasi Lapas Perempuan Semarang'));
    if ($siteName === '') {
        $siteName = 'Portal Dokumentasi Lapas Perempuan Semarang';
    }

    $instagramHandle = trim((string) site_setting('instagram_handle', '@lapasperempuansemarang'));
    if ($instagramHandle === '') {
        $instagramHandle = '@lapasperempuansemarang';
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
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Newsreader:opsz,wght@6..72,400..600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-warm-paper text-ink-900 antialiased selection:bg-navy selection:text-white">
    <a href="#login-main" class="skip-link">Lewati ke formulir masuk</a>

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Panel Identitas Institusional (Desktop) --}}
        <aside
            data-surface="dark"
            class="hidden lg:flex lg:col-span-5 xl:col-span-5 bg-navy-900 text-white border-r border-white/10 flex-col justify-between p-10 xl:p-14"
        >
            <div class="flex items-center gap-3.5">
                <span
                    class="shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-md bg-navy-950 border border-white/15"
                    aria-hidden="true"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <rect x="3.75" y="5.75" width="16.5" height="12.5" rx="2" stroke="#C6A15B"/>
                        <circle cx="12" cy="12" r="2.75" stroke="#FFFFFF"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[13px] font-medium text-gold-light tracking-wide">Panel Admin CMS</p>
                    <p class="text-[15px] font-medium text-white truncate">{{ $siteName }}</p>
                </div>
            </div>

            <div class="my-auto py-12 max-w-md space-y-6">
                <div class="w-10 h-[2px] bg-gold-light" aria-hidden="true"></div>
                <h2 class="font-editorial text-3xl xl:text-[36px] font-medium text-white leading-[1.18]">
                    Ruang Kurasi Dokumentasi Publik Terpadu
                </h2>
                <p class="text-[15px] text-white/75 leading-relaxed">
                    Kelola album foto kegiatan, sorotan Instagram {{ $instagramHandle }}, galeri video karya, serta pengaturan tampilan portal publik dari satu sistem terpusat.
                </p>

                <dl class="grid grid-cols-3 gap-4 pt-4 border-t border-white/12 text-[13px]">
                    <div>
                        <dt class="text-white/55">Arsip Foto</dt>
                        <dd class="mt-1 font-medium text-white">WebP &amp; Bebas EXIF</dd>
                    </div>
                    <div>
                        <dt class="text-white/55">Kurasi</dt>
                        <dd class="mt-1 font-medium text-white">Draft &amp; Izin Tayang</dd>
                    </div>
                    <div>
                        <dt class="text-white/55">Akses</dt>
                        <dd class="mt-1 font-medium text-white">Privat Admin</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-md border border-white/12 bg-navy-950/65 p-4 text-[13px] text-white/75 leading-relaxed">
                <p class="font-medium text-gold-light mb-1">Catatan Etika Publikasi</p>
                <p>
                    Pastikan setiap dokumentasi yang diterbitkan telah memperoleh persetujuan publikasi dan menghormati privasi Warga Binaan Pemasyarakatan serta keamanan fasilitas.
                </p>
            </div>
        </aside>

        {{-- Panel Formulir Masuk --}}
        <div class="lg:col-span-7 xl:col-span-7 flex flex-col min-h-screen">
            {{-- Header Ringkas Mobile/Tablet --}}
            <header data-surface="dark" class="lg:hidden bg-navy-900 text-white px-5 py-4 border-b border-white/10">
                <div class="flex items-center gap-3">
                    <span
                        class="shrink-0 inline-flex h-9 w-9 items-center justify-center rounded-md bg-navy-950 border border-white/15"
                        aria-hidden="true"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <rect x="3.75" y="5.75" width="16.5" height="12.5" rx="2" stroke="#C6A15B"/>
                            <circle cx="12" cy="12" r="2.75" stroke="#FFFFFF"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[12px] font-medium text-gold-light leading-tight">Panel Admin CMS</p>
                        <p class="text-[14px] font-medium text-white truncate leading-tight mt-0.5">{{ $siteName }}</p>
                    </div>
                </div>
            </header>

            <main id="login-main" tabindex="-1" class="flex-1 flex items-center justify-center px-5 py-10 sm:px-8 focus:outline-none">
                <div class="w-full max-w-[440px] space-y-6">
                    <div class="space-y-2">
                        <p class="text-[13px] font-medium text-gold-dark tracking-wide">
                            Akses Administrator
                        </p>
                        <h1 class="font-editorial text-3xl sm:text-[34px] font-medium text-navy-900 leading-tight">
                            Masuk ke Panel Admin
                        </h1>
                        <p class="text-[15px] text-ink-muted leading-relaxed">
                            Gunakan email dan kata sandi administrator terdaftar untuk mengelola konten dokumentasi.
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

                    <div class="rounded-lg border border-hairline bg-surface p-6 sm:p-8 shadow-xs">
                        <form
                            method="POST"
                            action="{{ route('admin.login.store') }}"
                            x-data="{ submitting: false, showPassword: false }"
                            @submit="submitting = true"
                            class="space-y-5"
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

                            <div class="flex items-center justify-between gap-3 pt-0.5">
                                <label for="remember" class="inline-flex items-center gap-2.5 min-h-[44px] text-[14px] text-ink-700 cursor-pointer select-none">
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
                            </div>

                            <x-button
                                type="submit"
                                variant="primary"
                                size="lg"
                                class="w-full"
                                x-bind:disabled="submitting"
                            >
                                <span x-show="!submitting">Masuk ke Panel Admin</span>
                                <span x-show="submitting" x-cloak>Memverifikasi Kredensial...</span>
                            </x-button>
                        </form>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1 text-[13px] text-ink-muted">
                        <p>Akses privat admin. Registrasi publik dinonaktifkan.</p>
                        <a
                            href="{{ url('/') }}"
                            class="editorial-link font-medium text-navy-900 self-start sm:self-auto"
                        >
                            &larr; Kembali ke Website
                        </a>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
