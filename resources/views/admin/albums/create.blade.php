@extends('layouts.admin')

@section('page_title', 'Buat Album Dokumentasi')
@section('page_subtitle', 'Lengkapi informasi dasar album sebelum mengunggah foto kegiatan.')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.albums.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        @if ($categories->isEmpty())
            <x-alert type="warning" title="Kategori Kegiatan Belum Tersedia" class="rounded-[14px]">
                Tambahkan minimal satu kategori kegiatan terlebih dahulu sebelum membuat album baru.
                <div class="mt-3">
                    <x-button variant="primary" size="sm" :href="route('admin.categories.create')">
                        Tambah Kategori
                    </x-button>
                </div>
            </x-alert>
        @else
            @include('admin.albums._form', [
                'action' => route('admin.albums.store'),
                'submitLabel' => 'Simpan & Lanjut Unggah Foto',
                'categories' => $categories,
                'defaultEventDate' => $defaultEventDate,
            ])
        @endif
    </div>
@endsection
