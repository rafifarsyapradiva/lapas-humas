@extends('layouts.admin')

@section('page_title', 'Tambah Video Karya')

@section('header_actions')
    <a href="{{ route('admin.videos.index') }}" class="admin-lg-btn-glass min-h-[36px] px-4 text-[13px]">
        Kembali
    </a>
@endsection

@section('content')
    <div class="admin-lg-stage space-y-5">
        <div class="admin-lg-orbs" aria-hidden="true">
            <span class="admin-lg-orb admin-lg-orb--navy"></span>
            <span class="admin-lg-orb admin-lg-orb--teal"></span>
            <span class="admin-lg-orb admin-lg-orb--gold"></span>
        </div>

        @include('admin.videos._form', [
            'action' => route('admin.videos.store'),
            'submitLabel' => 'Simpan Video',
            'nextSortOrder' => $nextSortOrder,
        ])
    </div>
@endsection
