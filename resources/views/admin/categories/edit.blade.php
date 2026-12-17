@extends('layouts.admin')

@section('page_title', 'Edit Kategori Kegiatan')
@section('page_subtitle', 'Perbarui nama, slug URL, deskripsi, atau urutan tampil kategori.')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.categories.index')">
        &larr; Daftar Kategori
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl">
        @include('admin.categories._form', [
            'category' => $category,
            'action' => route('admin.categories.update', $category),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
