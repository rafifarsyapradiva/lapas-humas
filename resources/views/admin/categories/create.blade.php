@extends('layouts.admin')

@section('page_title', 'Tambah Kategori Kegiatan')
@section('page_subtitle', 'Buat kategori baru untuk pengelompokan album dokumentasi kegiatan.')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.categories.index')">
        &larr; Daftar Kategori
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl">
        @include('admin.categories._form', [
            'action' => route('admin.categories.store'),
            'submitLabel' => 'Simpan Kategori',
            'nextSortOrder' => $nextSortOrder,
        ])
    </div>
@endsection
