@extends('layouts.admin')

@section('page_title', 'Edit Kategori Kegiatan')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.categories.index')">
        &larr; Daftar Kategori
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl space-y-5">
        <p class="text-[13.5px] text-slate-600">
            Perbarui nama, slug URL, deskripsi, atau urutan tampil kategori.
        </p>

        @include('admin.categories._form', [
            'category' => $category,
            'action' => route('admin.categories.update', $category),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
