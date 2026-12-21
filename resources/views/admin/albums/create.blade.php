@extends('layouts.admin')

@section('page_title', 'Buat Album Dokumentasi')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.albums.index')">
        &larr; Daftar Album
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl space-y-5">
        <p class="text-[13.5px] text-slate-600">
            Tambahkan metadata album kegiatan baru, lalu unggah koleksi foto dokumentasi pada langkah berikutnya.
        </p>

        @if ($categories->isEmpty())
            <x-alert type="warning" title="Kategori Kegiatan Belum Tersedia" class="rounded-[14px]">
                Tambahkan minimal satu kategori kegiatan terlebih dahulu sebelum membuat album dokumentasi baru.
                <div class="mt-3">
                    <x-button variant="primary" size="sm" :href="route('admin.categories.create')">
                        + Tambah Kategori Kegiatan
                    </x-button>
                </div>
            </x-alert>
        @else
            <x-alert type="info" title="Alur Unggah Foto Otomatis WebP" class="rounded-[14px]">
                Setelah informasi album disimpan, Anda akan langsung diarahkan ke halaman pengelolaan album untuk mengunggah banyak foto sekaligus (<em>drag &amp; drop</em>, konversi otomatis ke WebP, serta pembersihan metadata EXIF).
            </x-alert>

            @include('admin.albums._form', [
                'action' => route('admin.albums.store'),
                'submitLabel' => 'Simpan & Lanjut Unggah Foto',
                'categories' => $categories,
                'defaultEventDate' => $defaultEventDate,
            ])
        @endif
    </div>
@endsection
