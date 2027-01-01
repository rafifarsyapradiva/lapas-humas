@extends('layouts.admin')

@section('page_title', 'Tambah Media Sosial')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.social-links.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        @include('admin.social-links._form', [
            'action' => route('admin.social-links.store'),
            'submitLabel' => 'Simpan Media Sosial',
            'platformOptions' => $platformOptions,
            'platformMeta' => $platformMeta,
            'nextSortOrder' => $nextSortOrder,
        ])
    </div>
@endsection
