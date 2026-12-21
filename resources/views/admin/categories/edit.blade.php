@extends('layouts.admin')

@section('page_title', 'Edit Kategori Kegiatan')
@section('page_subtitle', $category->name)

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.categories.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        @include('admin.categories._form', [
            'category' => $category,
            'action' => route('admin.categories.update', $category),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
