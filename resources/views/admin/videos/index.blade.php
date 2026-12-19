@extends('layouts.admin')

@section('page_title', 'Galeri Video')
@section('page_subtitle', 'Kelola karya video YouTube, Vimeo, & Instagram terverifikasi whitelist, thumbnail kustom WebP multi-rasio, dan Video Unggulan.')

@section('header_actions')
    <x-button
        variant="outline"
        size="sm"
        :href="route('video.index')"
        target="_blank"
        rel="noopener noreferrer"
    >
        <span>Lihat Halaman Publik</span>
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
        </svg>
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.videos.create')">
        + Tambah Video
    </x-button>
@endsection

@section('content')
    @php
        $hasActiveFilters = $filters['search'] !== ''
            || $filters['category_label'] !== ''
            || $filters['status'] !== ''
            || $filters['per_page'] !== $defaultPerPage;
    @endphp

    <div class="space-y-6">
        {{-- Inline Flash Notifications --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('warning')) && trim((string) session('warning')) !== '')
            <x-alert type="warning" :dismissible="true">
                {{ session('warning') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Panel Pencarian & Filter --}}
        <section aria-label="Pencarian dan filter video" class="rounded-lg border border-hairline bg-surface p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.videos.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label for="video-search" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Cari Video
                    </label>
                    <input
                        id="video-search"
                        name="search"
                        type="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Judul video, kategori, peran kreator, atau sinopsis..."
                        class="editorial-field px-3.5 py-2.5 text-[15px] placeholder:text-ink-muted/70"
                    >
                </div>

                <div class="md:col-span-2">
                    <label for="video-category-filter" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Kategori Video
                    </label>
                    <select
                        id="video-category-filter"
                        name="category_label"
                        class="editorial-field px-3.5 py-2.5 pr-10 text-[15px]"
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
                    <label for="video-status-filter" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Status
                    </label>
                    <select
                        id="video-status-filter"
                        name="status"
                        class="editorial-field px-3.5 py-2.5 pr-10 text-[15px]"
                    >
                        <option value="" @selected($filters['status'] === '')>Semua Status</option>
                        <option value="published" @selected($filters['status'] === 'published')>Publik</option>
                        <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                        <option value="pending_clearance" @selected($filters['status'] === 'pending_clearance')>Belum Izin Tayang</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="video-per-page" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Per Halaman
                    </label>
                    <select
                        id="video-per-page"
                        name="per_page"
                        class="editorial-field px-3.5 py-2.5 pr-10 text-[15px] tabular-nums"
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

        {{-- Daftar Video --}}
        <section aria-labelledby="heading-video-list" class="rounded-lg border border-hairline bg-surface overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-hairline flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="heading-video-list" class="font-editorial text-xl font-medium text-navy-900">
                        Daftar Galeri Video Karya
                    </h2>
                    <p class="mt-0.5 text-[13px] text-ink-muted">
                        @if ($videos->isNotEmpty())
                            Menampilkan {{ $videos->firstItem() }}–{{ $videos->lastItem() }} dari {{ $videos->total() }} video (Video Unggulan ditampilkan paling atas).
                        @elseif ($videos->total() > 0 && $videos->currentPage() > $videos->lastPage())
                            Halaman {{ $videos->currentPage() }} melebihi batas halaman yang tersedia (total {{ $videos->lastPage() }} halaman, {{ $videos->total() }} video).
                        @else
                            Belum ada video yang sesuai dengan filter saat ini.
                        @endif
                    </p>
                </div>
                @if ($videos->hasPages() && $videos->isNotEmpty())
                    <span class="inline-flex items-center self-start sm:self-center rounded-full border border-hairline bg-warm-paper px-3 py-1 text-[12px] font-medium text-navy-900 tabular-nums whitespace-nowrap">
                        Halaman {{ $videos->currentPage() }} dari {{ $videos->lastPage() }}
                    </span>
                @endif
            </div>

            @if ($videos->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline bg-warm-paper/80 text-[13px] font-medium text-ink-muted">
                                <th scope="col" class="py-3.5 pl-5 pr-3 sm:pl-6">Video &amp; Platform</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Kategori</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Durasi &amp; Peran</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Urutan</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Status &amp; Izin</th>
                                <th scope="col" class="py-3.5 pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline text-[14px]">
                            @foreach ($videos as $video)
                                <tr class="hover:bg-warm-paper/55 transition-colors duration-150">
                                    <td class="py-4 pl-5 pr-3 sm:pl-6 align-top min-w-[310px]">
                                        <div class="flex items-start gap-3.5">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="relative shrink-0 block w-24 aspect-video-stage rounded-md overflow-hidden border border-hairline {{ $video->thumbnail_url ? 'bg-navy-950' : 'bg-warm-stone' }}"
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
                                                    <span class="h-full w-full flex items-center justify-center text-ink-muted/60">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                                                        </svg>
                                                    </span>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-1.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a
                                                        href="{{ route('admin.videos.edit', $video) }}"
                                                        class="text-[15px] font-medium text-navy-900 hover:text-navy-700 leading-snug"
                                                    >
                                                        {{ $video->title }}
                                                    </a>

                                                    @if ($video->is_featured)
                                                        <x-status-badge status="featured" size="sm">Video Unggulan</x-status-badge>
                                                    @endif
                                                </div>

                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12px] text-ink-muted">
                                                    <span class="font-mono truncate max-w-[200px]" title="{{ $video->slug }}">{{ $video->slug }}</span>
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

                                    <td class="py-4 px-3 align-top whitespace-nowrap">
                                        @if (is_string($video->category_label) && trim($video->category_label) !== '')
                                            <span class="inline-flex items-center rounded-md border border-hairline bg-warm-paper px-2.5 py-1 text-[13px] font-medium text-ink-700">
                                                {{ $video->category_label }}
                                            </span>
                                        @else
                                            <span class="text-ink-muted">-</span>
                                        @endif
                                    </td>

                                    <td class="py-4 px-3 align-top">
                                        <div class="space-y-0.5">
                                            <p class="text-[14px] font-medium text-ink-900 tabular-nums">
                                                {{ $video->duration ?: '-' }}
                                            </p>
                                            @if (is_string($video->creator_role) && trim($video->creator_role) !== '')
                                                <p class="text-[12px] text-ink-muted max-w-[180px] truncate" title="{{ $video->creator_role }}">
                                                    {{ $video->creator_role }}
                                                </p>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="py-4 px-3 align-top whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md border border-hairline bg-warm-paper px-2.5 py-0.5 text-[13px] font-medium text-ink-900 tabular-nums">
                                            #{{ $video->sort_order }}
                                        </span>
                                    </td>

                                    <td class="py-4 px-3 align-top">
                                        <x-status-badge
                                            :status="$video->status"
                                            :cleared="$video->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </td>

                                    <td class="py-4 pl-3 pr-5 sm:pr-6 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <x-button
                                                variant="outline"
                                                size="sm"
                                                :href="route('admin.videos.edit', $video)"
                                            >
                                                Edit
                                            </x-button>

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
                                                class="btn-editorial inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-md border border-danger-border bg-danger-soft text-[14px] font-medium text-danger hover:bg-danger hover:text-white hover:border-danger transition-colors duration-150 cursor-pointer"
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
                    <div class="px-5 py-4 sm:px-6 border-t border-hairline bg-warm-paper/40">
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
