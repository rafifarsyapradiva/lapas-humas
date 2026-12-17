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

    <div class="max-w-4xl space-y-6">
        {{-- Inline Flash Notification (melengkapi toast otomatis di layout admin) --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Ringkasan Identitas Akun --}}
        <section class="rounded-lg border border-hairline bg-surface p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <span
                        class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-navy-900 text-white font-semibold text-base"
                        aria-hidden="true"
                    >
                        {{ $initials }}
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-editorial text-xl font-medium text-navy-900 truncate">
                            {{ $user->name }}
                        </h2>
                        <p class="text-[14px] text-ink-muted truncate">
                            {{ $user->email }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-[13px] text-ink-muted">
                    <x-status-badge status="published" size="sm">Administrator Aktif</x-status-badge>
                    @if ($user->updated_at !== null)
                        <span>
                            Diperbarui {{ $user->updated_at->locale('id')->translatedFormat('d F Y') }}
                        </span>
                    @endif
                </div>
            </div>
        </section>

        {{-- Bagian 1: Informasi Profil --}}
        <section aria-labelledby="heading-profile-info" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-2">
            <div class="lg:col-span-4 space-y-1.5">
                <h2 id="heading-profile-info" class="font-editorial text-xl font-medium text-navy-900">
                    Informasi Profil
                </h2>
                <p class="text-[14px] text-ink-muted leading-relaxed">
                    Perbarui nama tampilan dan alamat email utama yang digunakan untuk masuk ke Panel Admin.
                </p>
            </div>

            <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6">
                @if ($hasProfileErrors)
                    <x-alert type="error" class="mb-5">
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

                    <div class="pt-2 flex items-center justify-end border-t border-hairline">
                        <x-button type="submit" variant="primary">
                            Simpan Perubahan Profil
                        </x-button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Bagian 2: Ubah Kata Sandi --}}
        <section aria-labelledby="heading-profile-password" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-4 border-t border-hairline">
            <div class="lg:col-span-4 space-y-1.5">
                <h2 id="heading-profile-password" class="font-editorial text-xl font-medium text-navy-900">
                    Ubah Kata Sandi
                </h2>
                <p class="text-[14px] text-ink-muted leading-relaxed">
                    Gunakan kombinasi kata sandi minimal 8 karakter. Setelah disimpan, sesi perangkat lama otomatis dibatalkan.
                </p>
            </div>

            <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6">
                @if ($hasPasswordErrors)
                    <x-alert type="error" class="mb-5">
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

                    <div class="pt-2 flex items-center justify-end border-t border-hairline">
                        <x-button type="submit" variant="primary">
                            Perbarui Kata Sandi
                        </x-button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Catatan Pemulihan Darurat via CLI --}}
        <section class="pt-2">
            <x-alert type="info" title="Pemulihan Kata Sandi Darurat (Tanpa SMTP)">
                Apabila administrator lupa kata sandi di server lokal XAMPP maupun shared hosting tanpa layanan email, jalankan perintah
                <code class="font-mono text-[13px] px-1.5 py-0.5 rounded bg-white/80 border border-teal-border text-navy-900">php artisan admin:reset-password</code>
                melalui terminal server untuk mengatur ulang kata sandi secara aman.
            </x-alert>
        </section>
    </div>
@endsection
