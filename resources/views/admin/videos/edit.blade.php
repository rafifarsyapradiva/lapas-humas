@extends('layouts.admin')

@section('page_title', 'Edit Video Karya')
@section('page_subtitle', $video->title)

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.videos.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        @include('admin.videos._form', [
            'video' => $video,
            'action' => route('admin.videos.update', $video),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
