@extends('layouts.admin')

@section('page_title', 'Tambah Video Karya')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.videos.index')">
        &larr; Daftar Video
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl space-y-5">
        <p class="text-[13.5px] text-slate-600">
            Tambahkan karya video dari YouTube, Vimeo, atau Instagram dengan sanitasi whitelist embed otomatis.
        </p>

        @include('admin.videos._form', [
            'action' => route('admin.videos.store'),
            'submitLabel' => 'Simpan Video',
            'nextSortOrder' => $nextSortOrder,
        ])
    </div>
@endsection
