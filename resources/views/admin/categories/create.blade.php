@extends('layouts.admin')

@section('page_title', 'Tambah Kategori Kegiatan')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.categories.index')">
        &larr; Daftar Kategori
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl space-y-5">
        <p class="text-[13.5px] text-slate-600">
            Buat kategori baru untuk pengelompokan album dokumentasi kegiatan.
        </p>

        @include('admin.categories._form', [
            'action' => route('admin.categories.store'),
            'submitLabel' => 'Simpan Kategori',
            'nextSortOrder' => $nextSortOrder,
        ])
    </div>
@endsection
