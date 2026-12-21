@extends('layouts.admin')

@section('page_title', 'Galeri Video')

@section('header_actions')
    <x-button
        variant="outline"
        size="sm"
        :href="route('video.index')"
        target="_blank"
        rel="noopener noreferrer"
    >
        Lihat Publik
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.videos.create')">
        Tambah Video
    </x-button>
@endsection

@section('content')
    @php
        $hasActiveFilters = $filters['search'] !== ''
            || $filters['category_label'] !== ''
            || $filters['status'] !== ''
            || $filters['per_page'] !== $defaultPerPage;
    @endphp

    <div class="space-y-5">
        {{-- Inline Flash Notifications --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true" class="rounded-[14px]">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('warning')) && trim((string) session('warning')) !== '')
            <x-alert type="warning" :dismissible="true" class="rounded-[14px]">
                {{ session('warning') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true" class="rounded-[14px]">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Daftar Video + Filter --}}
        <section aria-labelledby="heading-video-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.06] flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="heading-video-list" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                        Daftar Video
                        <span class="ml-1.5 font-normal text-slate-500 tabular-nums">{{ number_format($videos->total(), 0, ',', '.') }}</span>
                    </h2>
                </div>

                <form method="GET" action="{{ route('admin.videos.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                    <div class="sm:col-span-2 lg:col-span-4">
                        <input
                            id="video-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            aria-label="Cari video"
                            placeholder="Cari judul, kategori, atau kreator..."
                            class="editorial-field min-h-[38px] px-3 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            id="video-category-filter"
                            name="category_label"
                            aria-label="Filter kategori video"
                            class="editorial-field min-h-[38px] px-3 py-1.5 pr-8 text-[13.5px]"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach ($categoryLabels as $label)
                                <option
                                    value="{{ $label }}"
                                    @selected($filters['category_label'] === $label)
                                >
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            id="video-status-filter"
                            name="status"
                            aria-label="Filter status"
                            class="editorial-field min-h-[38px] px-3 py-1.5 pr-8 text-[13.5px]"
                        >
                            <option value="" @selected($filters['status'] === '')>Semua Status</option>
                            <option value="published" @selected($filters['status'] === 'published')>Publik</option>
                            <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                            <option value="pending_clearance" @selected($filters['status'] === 'pending_clearance')>Belum Izin Tayang</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            id="video-per-page"
                            name="per_page"
                            aria-label="Jumlah baris per halaman"
                            class="editorial-field min-h-[38px] px-3 py-1.5 pr-8 text-[13.5px] tabular-nums"
                        >
                            @foreach ($perPageOptions as $option)
                                <option value="{{ $option }}" @selected($filters['per_page'] === $option)>
                                    {{ $option }} baris
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2 flex items-center gap-2">
                        <x-button type="submit" variant="secondary" size="sm" class="min-h-[38px] flex-1">
                            Filter
                        </x-button>

                        @if ($hasActiveFilters)
                            <x-button variant="ghost" size="sm" :href="route('admin.videos.index')" class="min-h-[38px]">
                                Reset
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>

            @if ($videos->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6 w-14 text-center">No</th>
                                <th scope="col" class="px-3">Video</th>
                                <th scope="col" class="px-3">Kategori</th>
                                <th scope="col" class="px-3">Durasi</th>
                                <th scope="col" class="px-3">Status</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($videos as $video)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 text-center text-slate-500 tabular-nums">
                                        {{ $video->sort_order }}
                                    </td>

                                    <td class="px-3 min-w-[300px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="relative shrink-0 block w-20 aspect-video-stage rounded-lg overflow-hidden {{ $video->thumbnail_url ? 'bg-navy-950' : 'bg-slate-200/70' }}"
                                                tabindex="-1"
                                                aria-hidden="true"
                                            >
                                                @if ($video->thumbnail_url)
                                                    <img
                                                        src="{{ $video->thumbnail_url }}"
                                                        alt=""
                                                        loading="lazy"
                                                        class="h-full w-full object-contain"
                                                    >
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-0.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a
                                                        href="{{ route('admin.videos.edit', $video) }}"
                                                        class="font-medium text-navy-950 hover:text-navy-700 leading-snug transition-colors"
                                                    >
                                                        {{ $video->title }}
                                                    </a>

                                                    @if ($video->is_featured)
                                                        <x-status-badge status="featured" size="sm">Unggulan</x-status-badge>
                                                    @endif
                                                </div>

                                                <p class="text-[12px] text-slate-500 truncate max-w-[280px]">
                                                    {{ $video->provider_label ?? $video->slug }}@if ($video->has_local_video && $video->provider_label !== 'Video Lokal') &middot; MP4 Lokal@endif @if (is_string($video->creator_role) && trim($video->creator_role) !== '') &middot; {{ $video->creator_role }}@endif
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-700">
                                        {{ is_string($video->category_label) && trim($video->category_label) !== '' ? $video->category_label : '-' }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-600 tabular-nums">
                                        {{ $video->duration ?: '-' }}
                                    </td>

                                    <td class="px-3">
                                        <x-status-badge
                                            :status="$video->status"
                                            :cleared="$video->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </td>

                                    <td class="pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="admin-action-link"
                                            >
                                                Edit
                                            </a>

                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    name: 'delete-video',
                                                    action: @js(route('admin.videos.destroy', $video)),
                                                    method: 'DELETE',
                                                    title: 'Hapus Video?',
                                                    message: @js('Video "' . $video->title . '" beserta thumbnail kustomnya akan dihapus permanen.'),
                                                    confirmText: 'Hapus',
                                                })"
                                                aria-label="Hapus video {{ $video->title }}"
                                                class="admin-action-link-danger"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($videos->hasPages())
                    <div class="px-5 py-3.5 sm:px-6 border-t border-navy-900/[0.06]">
                        {{ $videos->links('components.editorial-pagination', [
                            'itemLabel' => 'video',
                            'ariaLabel' => 'Navigasi halaman daftar video admin',
                            'compact' => true,
                        ]) }}
                    </div>
                @endif
            @else
                <div class="p-6">
                    @if ($videos->total() > 0 && $videos->currentPage() > $videos->lastPage())
                        <x-empty-state
                            title="Halaman tidak ditemukan"
                            :description="'Total tersedia ' . $videos->lastPage() . ' halaman.'"
                        >
                            <x-button variant="primary" size="sm" :href="$videos->url($videos->lastPage())">
                                Ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($hasActiveFilters)
                        <x-empty-state
                            title="Video tidak ditemukan"
                            description="Tidak ada video yang cocok dengan filter saat ini."
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.videos.index')">
                                Reset Filter
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            title="Belum ada video"
                            description="Tambahkan karya video dari YouTube, Vimeo, atau Instagram."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.videos.create')">
                                Tambah Video
                            </x-button>
                        </x-empty-state>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection

@push('modals')
    <x-confirm-modal name="delete-video" />
@endpush
