@extends('layouts.admin')

@section('page_title', 'Tambah Video Karya')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.videos.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-5">
        @include('admin.videos._form', [
            'action' => route('admin.videos.store'),
            'submitLabel' => 'Simpan Video',
            'nextSortOrder' => $nextSortOrder,
            'defaultVideoDate' => $defaultVideoDate ?? now()->format('Y-m-d'),
        ])
    </div>
@endsection
