@extends('layouts.admin')

@section('page_title', 'Tambah Video Karya')
@section('page_subtitle', 'Tambahkan karya video dari YouTube, Vimeo, Instagram, atau file MP4 lokal.')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.videos.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        @include('admin.videos._form', [
            'action' => route('admin.videos.store'),
            'submitLabel' => 'Simpan Video',
            'nextSortOrder' => $nextSortOrder,
        ])
    </div>
@endsection
