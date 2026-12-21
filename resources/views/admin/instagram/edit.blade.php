@extends('layouts.admin')

@section('page_title', 'Edit Highlight Instagram')
@section('page_subtitle', 'Perbarui detail unggahan, thumbnail lokal, dan izin publikasi.')

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.instagram.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        @include('admin.instagram._form', [
            'highlight' => $highlight,
            'action' => route('admin.instagram.update', $highlight),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
