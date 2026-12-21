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
        <span>Lihat Publik</span>
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
        </svg>
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.videos.create')">
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
        </svg>
        <span>Tambah Video</span>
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
        {{-- Ringkasan Singkat Halaman --}}
        <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-[13.5px] text-slate-600 leading-relaxed">
                Kelola karya video YouTube, Vimeo, &amp; Instagram terverifikasi, thumbnail WebP, dan Video Unggulan.
            </p>
            <span class="admin-glass-capsule self-start sm:self-center tabular-nums">
                <span class="h-1.5 w-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                <span>{{ number_format($videos->total(), 0, ',', '.') }} video tersimpan</span>
            </span>
        </section>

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

        {{-- Panel Pencarian & Filter --}}
        <section aria-label="Pencarian dan filter video" class="admin-card p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.videos.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label for="video-search" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Cari Video
                    </label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="video-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            placeholder="Judul video, kategori, atau kreator..."
                            class="editorial-field pl-10 pr-3.5 py-2.5 text-[14px] placeholder:text-slate-400"
                        >
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label for="video-category-filter" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Kategori
                    </label>
                    <select
                        id="video-category-filter"
                        name="category_label"
                        class="editorial-field px-3.5 py-2.5 pr-9 text-[14px]"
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

                <div class="md:col-span-2">
                    <label for="video-status-filter" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Status
                    </label>
                    <select
                        id="video-status-filter"
                        name="status"
                        class="editorial-field px-3.5 py-2.5 pr-9 text-[14px]"
                    >
                        <option value="" @selected($filters['status'] === '')>Semua Status</option>
                        <option value="published" @selected($filters['status'] === 'published')>Publik</option>
                        <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                        <option value="pending_clearance" @selected($filters['status'] === 'pending_clearance')>Belum Izin Tayang</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="video-per-page" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Tampilkan
                    </label>
                    <select
                        id="video-per-page"
                        name="per_page"
                        class="editorial-field px-3.5 py-2.5 pr-9 text-[14px] tabular-nums"
                    >
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($filters['per_page'] === $option)>
                                {{ $option }} baris
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <x-button type="submit" variant="primary" size="md" class="flex-1">
                        Terapkan
                    </x-button>

                    @if ($hasActiveFilters)
                        <x-button variant="secondary" size="md" :href="route('admin.videos.index')" title="Reset semua filter">
                            Reset
                        </x-button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Tabel Daftar Video --}}
        <section aria-labelledby="heading-video-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="heading-video-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Daftar Galeri Video Karya
                    </h2>
                    <p class="mt-0.5 text-[12.5px] text-slate-500">
                        @if ($videos->isNotEmpty())
                            Menampilkan {{ $videos->firstItem() }}–{{ $videos->lastItem() }} dari {{ $videos->total() }} video (Video Unggulan ditampilkan paling atas).
                        @elseif ($videos->total() > 0 && $videos->currentPage() > $videos->lastPage())
                            Halaman {{ $videos->currentPage() }} melebihi batas halaman (total {{ $videos->lastPage() }} halaman, {{ $videos->total() }} video).
                        @else
                            Belum ada video yang sesuai dengan filter saat ini.
                        @endif
                    </p>
                </div>
                @if ($videos->hasPages() && $videos->isNotEmpty())
                    <span class="inline-flex items-center self-start sm:self-center rounded-full border border-navy-900/10 bg-white/75 px-3 py-1 text-[12px] font-medium text-navy-900 tabular-nums whitespace-nowrap">
                        Hal. {{ $videos->currentPage() }} / {{ $videos->lastPage() }}
                    </span>
                @endif
            </div>

            @if ($videos->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6">Video &amp; Platform</th>
                                <th scope="col" class="px-3">Kategori</th>
                                <th scope="col" class="px-3">Durasi &amp; Peran</th>
                                <th scope="col" class="px-3 text-center">Urutan</th>
                                <th scope="col" class="px-3">Status &amp; Izin</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[14px]">
                            @foreach ($videos as $video)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 min-w-[310px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="relative shrink-0 block w-24 aspect-video-stage rounded-[10px] overflow-hidden border border-navy-900/10 {{ $video->thumbnail_url ? 'bg-navy-950' : 'bg-slate-100' }}"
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
                                                @else
                                                    <span class="h-full w-full flex items-center justify-center text-slate-400">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                                                        </svg>
                                                    </span>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a
                                                        href="{{ route('admin.videos.edit', $video) }}"
                                                        class="text-[14.5px] font-semibold text-navy-950 hover:text-navy-700 leading-snug transition-colors"
                                                    >
                                                        {{ $video->title }}
                                                    </a>

                                                    @if ($video->is_featured)
                                                        <x-status-badge status="featured" size="sm">Unggulan</x-status-badge>
                                                    @endif
                                                </div>

                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12px] text-slate-500">
                                                    <span class="truncate max-w-[200px]" title="{{ $video->slug }}">{{ $video->slug }}</span>
                                                    @if ($video->provider_label)
                                                        <span aria-hidden="true">&middot;</span>
                                                        <span class="font-medium text-navy-800">{{ $video->provider_label }}</span>
                                                    @endif
                                                    @if ($video->has_local_video && $video->provider_label !== 'Video Lokal')
                                                        <span aria-hidden="true">&middot;</span>
                                                        <span class="font-medium text-teal-dark">MP4 Lokal</span>
                                                    @endif
                                                    @if (! $video->thumbnail_path && $video->thumbnail_url)
                                                        <span aria-hidden="true">&middot;</span>
                                                        <span>Thumb otomatis</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        @if (is_string($video->category_label) && trim($video->category_label) !== '')
                                            <span class="admin-glass-chip">
                                                {{ $video->category_label }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <td class="px-3">
                                        <div class="space-y-0.5">
                                            <p class="text-[13.5px] font-medium text-navy-950 tabular-nums">
                                                {{ $video->duration ?: '-' }}
                                            </p>
                                            @if (is_string($video->creator_role) && trim($video->creator_role) !== '')
                                                <p class="text-[12px] text-slate-500 max-w-[180px] truncate" title="{{ $video->creator_role }}">
                                                    {{ $video->creator_role }}
                                                </p>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-center">
                                        <span class="admin-glass-squircle">
                                            {{ $video->sort_order }}
                                        </span>
                                    </td>

                                    <td class="px-3">
                                        <x-status-badge
                                            :status="$video->status"
                                            :cleared="$video->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </td>

                                    <td class="pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="admin-action-btn"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                                </svg>
                                                <span>Edit</span>
                                            </a>

                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    name: 'delete-video',
                                                    action: @js(route('admin.videos.destroy', $video)),
                                                    method: 'DELETE',
                                                    title: 'Hapus Video Karya?',
                                                    message: @js('Video "' . $video->title . '" beserta file thumbnail kustom WebP (jika ada) akan dihapus secara permanen.'),
                                                    confirmText: 'Ya, Hapus Video',
                                                })"
                                                aria-label="Hapus video {{ $video->title }}"
                                                class="admin-action-danger"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/>
                                                </svg>
                                                <span>Hapus</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($videos->hasPages())
                    <div class="px-5 py-4 sm:px-6 border-t border-navy-900/[0.07] bg-white/30">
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
                            icon="search"
                            title="Halaman tidak ditemukan"
                            :description="'Halaman ' . $videos->currentPage() . ' melebihi total halaman yang tersedia (' . $videos->lastPage() . ' halaman untuk ' . $videos->total() . ' video).'"
                        >
                            <x-button variant="primary" size="sm" :href="$videos->url($videos->lastPage())">
                                Kembali ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($hasActiveFilters)
                        <x-empty-state
                            icon="search"
                            title="Video tidak ditemukan"
                            description="Tidak ada video yang cocok dengan kata kunci atau filter kategori/status yang dipilih."
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.videos.index')">
                                Reset Semua Filter
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            icon="video"
                            title="Belum ada video karya"
                            description="Tambahkan karya video pertama dari YouTube, Vimeo, atau Instagram lengkap dengan kategori, peran kreator, dan penanda Video Unggulan."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.videos.create')">
                                + Tambah Video Pertama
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
