@extends('layouts.admin')

@section('page_title', 'Edit Media Sosial')
@section('page_subtitle', $socialLink->label)

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.social-links.index')">
        Kembali
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        @include('admin.social-links._form', [
            'socialLink' => $socialLink,
            'action' => route('admin.social-links.update', $socialLink),
            'submitLabel' => 'Simpan Perubahan',
            'platformOptions' => $platformOptions,
            'platformMeta' => $platformMeta,
        ])
    </div>
@endsection
