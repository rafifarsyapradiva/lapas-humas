@extends('layouts.admin')

@section('page_title', 'Tambah Highlight Instagram')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.instagram.index')">
        &larr; Daftar Highlight IG
    </x-button>
@endsection

@section('content')
    <div class="max-w-5xl space-y-5">
        <p class="text-[13.5px] text-slate-600">
            Tambahkan tautan postingan resmi @lapasperempuansemarang dan unggah thumbnail WebP lokal.
        </p>

        @include('admin.instagram._form', [
            'action' => route('admin.instagram.store'),
            'submitLabel' => 'Simpan Highlight',
            'nextSortOrder' => $nextSortOrder,
            'defaultPostedAt' => $defaultPostedAt,
        ])
    </div>
@endsection
