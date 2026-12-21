@extends('layouts.admin')

@section('page_title', 'Profil Admin')
@section('page_subtitle', 'Kelola informasi identitas akun administrator dan pembaruan kata sandi.')

@section('content')
    @php
        $nameParts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
        $initials = strtoupper(
            mb_substr($nameParts[0] ?? 'A', 0, 1) .
            (isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : '')
        );
        $hasProfileErrors = $errors->hasAny(['name', 'email']);
        $hasPasswordErrors = $errors->hasAny(['current_password', 'password', 'password_confirmation']);
    @endphp

    <div class="ios-lg-stage space-y-6">
        {{-- Ambient Refracted Orbs behind Liquid Glass --}}
        <div class="ios-lg-ambient" aria-hidden="true">
            <span class="ios-lg-orb ios-lg-orb--navy"></span>
            <span class="ios-lg-orb ios-lg-orb--teal"></span>
            <span class="ios-lg-orb ios-lg-orb--gold"></span>
        </div>

        {{-- Inline Flash Notifications --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true" class="rounded-[18px] ring-1 ring-inset ring-emerald-500/20">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true" class="rounded-[18px] ring-1 ring-inset ring-red-500/20">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Header Kartu Identitas Akun (iOS 26/27 Liquid Glass) --}}
        <section class="ios-lg-card p-5 sm:p-7">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="flex items-center gap-4 min-w-0">
                    <div
                        class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-[20px] bg-gradient-to-br from-navy-800 via-navy-900 to-navy-950 text-white font-semibold text-xl tracking-tight shadow-[inset_0_1.5px_1.5px_rgba(255,255,255,0.38),0_14px_28px_-12px_rgba(15,36,62,0.58)] ring-2 ring-white/80"
                        aria-hidden="true"
                    >
                        {{ $initials }}
                    </div>

                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-[21px] font-semibold text-navy-950 tracking-tight truncate">
                                {{ $user->name }}
                            </h2>
                            <x-status-badge status="published" size="sm">Administrator Aktif</x-status-badge>
                        </div>
                        <p class="text-[14px] text-slate-600 truncate">
                            {{ $user->email }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:items-center gap-3 shrink-0">
                    <div class="ios-lg-well px-4 py-2.5 text-left sm:text-right">
                        <p class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500">Peran Akun</p>
                        <p class="mt-0.5 text-[13.5px] font-semibold text-navy-950">Admin Utama</p>
                    </div>
                    @if ($user->updated_at !== null)
                        <div class="ios-lg-well px-4 py-2.5 text-left sm:text-right">
                            <p class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500">Terakhir Diperbarui</p>
                            <p class="mt-0.5 text-[13.5px] font-semibold text-navy-950 tabular-nums">
                                {{ $user->updated_at->locale('id')->translatedFormat('d M Y') }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Dua Kolom Utama: Informasi Profil & Keamanan Kata Sandi --}}
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
            {{-- Bagian 1: Informasi Profil --}}
            <section aria-labelledby="heading-profile-info" class="ios-lg-card p-5 sm:p-6 flex flex-col">
                <div class="flex items-start gap-3.5 pb-5 border-b border-navy-900/[0.08]">
                    <span class="ios-lg-squircle inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[14px] text-navy-900" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="8" r="4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 20a7 7 0 0114 0"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="heading-profile-info" class="text-[16.5px] font-semibold text-navy-950 tracking-tight">
                            Informasi Profil
                        </h2>
                        <p class="mt-0.5 text-[13.5px] text-slate-600 leading-relaxed">
                            Perbarui nama tampilan dan alamat email utama yang digunakan untuk masuk ke Panel Admin.
                        </p>
                    </div>
                </div>

                <div class="pt-5">
                    @if ($hasProfileErrors)
                        <x-alert type="error" class="mb-5 rounded-[14px]">
                            Mohon periksa kembali isian informasi profil yang ditandai di bawah ini.
                        </x-alert>
                    @endif

                    <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <x-form-input
                            name="name"
                            label="Nama Lengkap"
                            :value="$user->name"
                            autocomplete="name"
                            maxlength="120"
                            :required="true"
                        />

                        <x-form-input
                            name="email"
                            type="email"
                            label="Alamat Email"
                            :value="$user->email"
                            autocomplete="email"
                            hint="Pastikan email aktif dan mudah diingat karena tidak tersedia registrasi publik."
                            :required="true"
                        />

                        <div class="pt-4 flex items-center justify-end border-t border-navy-900/[0.08]">
                            <button
                                type="submit"
                                class="ios-liquid-cta inline-flex items-center justify-center min-h-[42px] px-6 py-2 rounded-full text-[14px] font-semibold text-white cursor-pointer"
                            >
                                Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            {{-- Bagian 2: Ubah Kata Sandi --}}
            <section aria-labelledby="heading-profile-password" class="ios-lg-card p-5 sm:p-6 flex flex-col">
                <div class="flex items-start gap-3.5 pb-5 border-b border-navy-900/[0.08]">
                    <span class="ios-lg-squircle inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[14px] text-teal-dark" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="4" y="11" width="16" height="10" rx="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 018 0v4"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="heading-profile-password" class="text-[16.5px] font-semibold text-navy-950 tracking-tight">
                            Ubah Kata Sandi
                        </h2>
                        <p class="mt-0.5 text-[13.5px] text-slate-600 leading-relaxed">
                            Minimal 8 karakter. Setelah disimpan, sesi perangkat lama otomatis dibatalkan.
                        </p>
                    </div>
                </div>

                <div class="pt-5">
                    @if ($hasPasswordErrors)
                        <x-alert type="error" class="mb-5 rounded-[14px]">
                            Pembaruan kata sandi gagal. Periksa pesan validasi pada kolom di bawah ini.
                        </x-alert>
                    @endif

                    <form method="POST" action="{{ route('admin.profile.password.update') }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        {{-- Membantu pengelola kata sandi browser & aksesibilitas tanpa ikut dikirim di payload form --}}
                        <input
                            type="email"
                            value="{{ $user->email }}"
                            autocomplete="username"
                            tabindex="-1"
                            aria-hidden="true"
                            readonly
                            class="sr-only"
                        >

                        <x-form-input
                            name="current_password"
                            type="password"
                            label="Kata Sandi Saat Ini"
                            autocomplete="current-password"
                            :required="true"
                        />

                        <x-form-input
                            name="password"
                            type="password"
                            label="Kata Sandi Baru"
                            autocomplete="new-password"
                            hint="Minimal 8 karakter dan berbeda dari kata sandi saat ini."
                            :required="true"
                        />

                        <x-form-input
                            name="password_confirmation"
                            type="password"
                            label="Konfirmasi Kata Sandi Baru"
                            autocomplete="new-password"
                            :required="true"
                        />

                        <div class="pt-4 flex items-center justify-end border-t border-navy-900/[0.08]">
                            <button
                                type="submit"
                                class="ios-liquid-cta inline-flex items-center justify-center min-h-[42px] px-6 py-2 rounded-full text-[14px] font-semibold text-white cursor-pointer"
                            >
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        {{-- Catatan Pemulihan Darurat via CLI --}}
        <section class="ios-lg-card p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="ios-lg-squircle inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[14px] text-amber-800" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 17l6-6-6-6M12 19h8"/>
                        </svg>
                    </span>
                    <div class="min-w-0 space-y-1">
                        <h3 class="text-[14.5px] font-semibold text-navy-950">
                            Pemulihan Kata Sandi Darurat (Tanpa SMTP)
                        </h3>
                        <p class="text-[13.5px] text-slate-600 leading-relaxed">
                            Apabila administrator lupa kata sandi di server lokal XAMPP maupun hosting tanpa layanan email, jalankan perintah CLI berikut melalui terminal server.
                        </p>
                    </div>
                </div>

                <code class="shrink-0 self-start sm:self-center inline-flex items-center rounded-full border border-white/20 bg-navy-950/90 px-4 py-2 text-[12.5px] font-medium text-gold-light shadow-[inset_0_1px_1px_rgba(255,255,255,0.22),0_10px_22px_-12px_rgba(10,25,43,0.55)] backdrop-blur-md select-all">
                    php artisan admin:reset-password
                </code>
            </div>
        </section>
    </div>
@endsection
