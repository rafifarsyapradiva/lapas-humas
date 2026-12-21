@extends('layouts.admin')

@section('page_title', 'Edit Video Karya')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.videos.index')">
        &larr; Daftar Video
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl space-y-5">
        <p class="text-[13.5px] text-slate-600">
            Perbarui metadata video, URL embed, thumbnail kustom WebP, status unggulan, atau izin publikasi.
        </p>

        @include('admin.videos._form', [
            'video' => $video,
            'action' => route('admin.videos.update', $video),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
