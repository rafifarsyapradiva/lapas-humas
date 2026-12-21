@extends('layouts.admin')

@section('page_title', 'Tambah Highlight Instagram')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.instagram.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl">
        @include('admin.instagram._form', [
            'action' => route('admin.instagram.store'),
            'submitLabel' => 'Simpan Highlight',
            'nextSortOrder' => $nextSortOrder,
            'defaultPostedAt' => $defaultPostedAt,
        ])
    </div>
@endsection
