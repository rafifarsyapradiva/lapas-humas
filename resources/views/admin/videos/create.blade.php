@extends('layouts.admin')

@section('page_title', 'Tambah Video Karya')
@section('page_subtitle', 'Tambahkan karya video dari YouTube, Vimeo, atau Instagram dengan sanitasi whitelist embed otomatis.')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.videos.index')">
        &larr; Daftar Video
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl">
        @include('admin.videos._form', [
            'action' => route('admin.videos.store'),
            'submitLabel' => 'Simpan Video',
            'nextSortOrder' => $nextSortOrder,
        ])
    </div>
@endsection
