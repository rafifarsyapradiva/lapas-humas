@extends('layouts.admin')

@section('page_title', 'Edit Video Karya')
@section('page_subtitle', $video->title)

@section('header_actions')
    @if ($video->isPublished())
        <a
            href="{{ route('video.index') }}"
            target="_blank"
            rel="noopener noreferrer"
            class="admin-lg-btn-glass min-h-[36px] px-4 text-[13px]"
        >
            Lihat Publik
        </a>
    @endif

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
            'video' => $video,
            'action' => route('admin.videos.update', $video),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
