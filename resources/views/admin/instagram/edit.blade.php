@extends('layouts.admin')

@section('page_title', 'Edit Highlight Instagram')
@section('page_subtitle', 'Perbarui tautan postingan, caption, urutan tampil, thumbnail WebP, atau status publikasi.')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.instagram.index')">
        &larr; Daftar Highlight IG
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl">
        @include('admin.instagram._form', [
            'highlight' => $highlight,
            'action' => route('admin.instagram.update', $highlight),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
