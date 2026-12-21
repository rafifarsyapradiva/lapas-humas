@extends('layouts.admin')

@section('page_title', 'Tambah Highlight Instagram')
@section('page_subtitle', 'Tambahkan postingan pilihan beserta thumbnail WebP lokal dan izin publikasi.')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.instagram.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        @include('admin.instagram._form', [
            'action' => route('admin.instagram.store'),
            'submitLabel' => 'Simpan Highlight',
            'nextSortOrder' => $nextSortOrder,
            'defaultPostedAt' => $defaultPostedAt,
        ])
    </div>
@endsection
