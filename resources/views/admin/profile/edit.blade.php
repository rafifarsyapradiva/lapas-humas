@extends('layouts.admin')

@section('page_title', 'Profil Admin')
@section('page_subtitle', 'Identitas akun dan kata sandi administrator.')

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

    <div class="space-y-6">
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true" class="rounded-[14px]">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true" class="rounded-[14px]">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Ringkasan Akun --}}
        <section class="admin-card p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <span
                        class="inline-flex h-13 w-13 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-navy-700 to-navy-950 text-white font-semibold text-base shadow-[inset_0_1.5px_1px_rgba(255,255,255,0.4),0_8px_18px_-8px_rgba(15,36,62,0.48)] ring-2 ring-white/85"
                        aria-hidden="true"
                    >
                        {{ $initials }}
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-[18px] font-semibold text-navy-950 truncate">
                            {{ $user->name }}
                        </h2>
                        <p class="text-[13.5px] text-slate-600 truncate">
                            {{ $user->email }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-[13px] text-slate-500">
                    <x-status-badge status="published" size="sm">Administrator Aktif</x-status-badge>
                    @if ($user->updated_at !== null)
                        <span>
                            Diperbarui {{ $user->updated_at->locale('id')->translatedFormat('d M Y') }}
                        </span>
                    @endif
                </div>
            </div>
        </section>

        {{-- Informasi Profil & Ubah Kata Sandi --}}
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
            <section aria-labelledby="heading-profile-info" class="admin-card p-5 sm:p-6">
                <div class="pb-4 border-b border-navy-900/[0.07]">
                    <h2 id="heading-profile-info" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Informasi Profil
                    </h2>
                    <p class="mt-0.5 text-[13px] text-slate-600">
                        Nama tampilan dan email untuk masuk ke panel admin.
                    </p>
                </div>

                <div class="pt-5">
                    @if ($hasProfileErrors)
                        <x-alert type="error" class="mb-5 rounded-[12px]">
                            Periksa kembali isian profil yang ditandai.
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
                            label="Email"
                            :value="$user->email"
                            autocomplete="email"
                            :required="true"
                        />

                        <div class="pt-4 flex items-center justify-end border-t border-navy-900/[0.07]">
                            <x-button type="submit" variant="primary" class="bg-navy text-white border-navy hover:bg-navy-800">
                                Simpan Perubahan Profil
                            </x-button>
                        </div>
                    </form>
                </div>
            </section>

            <section aria-labelledby="heading-profile-password" class="admin-card p-5 sm:p-6">
                <div class="pb-4 border-b border-navy-900/[0.07]">
                    <h2 id="heading-profile-password" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Ubah Kata Sandi
                    </h2>
                    <p class="mt-0.5 text-[13px] text-slate-600">
                        Minimal 8 karakter. Sesi perangkat lama otomatis berakhir.
                    </p>
                </div>

                <div class="pt-5">
                    @if ($hasPasswordErrors)
                        <x-alert type="error" class="mb-5 rounded-[12px]">
                            Periksa kembali kolom kata sandi yang ditandai.
                        </x-alert>
                    @endif

                    <form method="POST" action="{{ route('admin.profile.password.update') }}" class="space-y-5">
                        @csrf
                        @method('PUT')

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
                            :required="true"
                        />

                        <x-form-input
                            name="password_confirmation"
                            type="password"
                            label="Konfirmasi Kata Sandi Baru"
                            autocomplete="new-password"
                            :required="true"
                        />

                        <div class="pt-4 flex items-center justify-end border-t border-navy-900/[0.07]">
                            <x-button type="submit" variant="primary" class="bg-navy text-white border-navy hover:bg-navy-800">
                                Perbarui Kata Sandi
                            </x-button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        {{-- Pemulihan Darurat --}}
        <section class="admin-card px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-[13.5px] text-slate-600">
                Lupa kata sandi tanpa SMTP? Jalankan perintah reset melalui terminal server.
            </p>
            <code class="shrink-0 self-start sm:self-center rounded-full border border-white/90 bg-white/75 px-3.5 py-1.5 text-[12.5px] font-medium text-navy-900 shadow-[0_0_0_1px_rgba(15,36,62,0.08),inset_0_1px_0_#fff] select-all">
                php artisan admin:reset-password
            </code>
        </section>
    </div>
@endsection
