@extends('layouts.admin')

@section('page_title', 'Edit Video Karya')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.videos.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl">
        @include('admin.videos._form', [
            'video' => $video,
            'action' => route('admin.videos.update', $video),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
