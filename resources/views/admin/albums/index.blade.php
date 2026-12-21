@extends('layouts.admin')

@section('page_title', 'Album & Foto')

@section('header_actions')
    <x-button
        variant="outline"
        size="sm"
        :href="route('gallery.index')"
        target="_blank"
        rel="noopener noreferrer"
    >
        <span>Lihat Publik</span>
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
        </svg>
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.albums.create')">
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
        </svg>
        <span>Buat Album Baru</span>
    </x-button>
@endsection

@section('content')
    @php
        $hasActiveFilters = $filters['search'] !== ''
            || $filters['category_id'] !== null
            || $filters['status'] !== ''
            || $filters['per_page'] !== $defaultPerPage;
    @endphp

    <div class="space-y-5">
        {{-- Ringkasan Singkat Halaman --}}
        <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-[13.5px] text-slate-600 leading-relaxed">
                Kelola album dokumentasi kegiatan, verifikasi izin publikasi, dan arsip foto WebP.
            </p>
            <span class="admin-glass-capsule self-start sm:self-center tabular-nums">
                <span class="h-1.5 w-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                <span>{{ number_format($albums->total(), 0, ',', '.') }} album tersimpan</span>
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
        <section aria-label="Pencarian dan filter album" class="admin-card p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.albums.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label for="album-search" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Cari Album
                    </label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="album-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            placeholder="Judul acara, slug, fotografer..."
                            class="editorial-field pl-10 pr-3.5 py-2.5 text-[14px] placeholder:text-slate-400"
                        >
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label for="album-category-filter" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Kategori
                    </label>
                    <select
                        id="album-category-filter"
                        name="category_id"
                        class="editorial-field px-3.5 py-2.5 pr-9 text-[14px]"
                    >
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option
                                value="{{ $category->id }}"
                                @selected($filters['category_id'] === $category->id)
                            >
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="album-status-filter" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Status
                    </label>
                    <select
                        id="album-status-filter"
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
                    <label for="album-per-page" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Tampilkan
                    </label>
                    <select
                        id="album-per-page"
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
                        <x-button variant="secondary" size="md" :href="route('admin.albums.index')" title="Reset semua filter">
                            Reset
                        </x-button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Tabel Daftar Album --}}
        <section aria-labelledby="heading-album-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="heading-album-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Daftar Album Dokumentasi
                    </h2>
                    <p class="mt-0.5 text-[12.5px] text-slate-500">
                        @if ($albums->isNotEmpty())
                            Menampilkan {{ $albums->firstItem() }}–{{ $albums->lastItem() }} dari {{ $albums->total() }} album, diurutkan terbaru berdasarkan tanggal kegiatan.
                        @elseif ($albums->total() > 0 && $albums->currentPage() > $albums->lastPage())
                            Halaman {{ $albums->currentPage() }} melebihi batas halaman (total {{ $albums->lastPage() }} halaman, {{ $albums->total() }} album).
                        @else
                            Belum ada album yang sesuai dengan filter saat ini.
                        @endif
                    </p>
                </div>
                @if ($albums->hasPages() && $albums->isNotEmpty())
                    <span class="inline-flex items-center self-start sm:self-center rounded-full border border-navy-900/10 bg-white/75 px-3 py-1 text-[12px] font-medium text-navy-900 tabular-nums whitespace-nowrap">
                        Hal. {{ $albums->currentPage() }} / {{ $albums->lastPage() }}
                    </span>
                @endif
            </div>

            @if ($albums->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6">Album Kegiatan</th>
                                <th scope="col" class="px-3">Kategori</th>
                                <th scope="col" class="px-3">Tanggal Acara</th>
                                <th scope="col" class="px-3">Foto</th>
                                <th scope="col" class="px-3">Status &amp; Izin</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[14px]">
                            @foreach ($albums as $album)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 min-w-[290px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.albums.edit', $album) }}"
                                                class="shrink-0 block w-20 aspect-editorial-card rounded-[10px] overflow-hidden border border-navy-900/10 bg-slate-100"
                                                tabindex="-1"
                                                aria-hidden="true"
                                            >
                                                @if ($album->cover_url)
                                                    <img
                                                        src="{{ $album->cover_url }}"
                                                        alt=""
                                                        loading="lazy"
                                                        class="h-full w-full object-cover"
                                                    >
                                                @else
                                                    <span class="h-full w-full flex items-center justify-center text-slate-400">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                            <circle cx="8.5" cy="10" r="1.5"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                                        </svg>
                                                    </span>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-0.5">
                                                <a
                                                    href="{{ route('admin.albums.edit', $album) }}"
                                                    class="block text-[14.5px] font-semibold text-navy-950 hover:text-navy-700 leading-snug transition-colors"
                                                >
                                                    {{ $album->title }}
                                                </a>
                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12px] text-slate-500">
                                                    <span class="truncate max-w-[220px]" title="{{ $album->slug }}">{{ $album->slug }}</span>
                                                    @if (is_string($album->photographer) && trim($album->photographer) !== '')
                                                        <span aria-hidden="true">&middot;</span>
                                                        <span class="truncate max-w-[180px]">{{ $album->photographer }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <span class="admin-glass-chip">
                                            {{ $album->category?->name ?? 'Tanpa Kategori' }}
                                        </span>
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-[13.5px] text-slate-600 tabular-nums">
                                        {{ $album->formatted_event_date ?? '-' }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <a
                                            href="{{ route('admin.albums.edit', $album) }}#kelola-foto"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-teal-border bg-teal-soft px-2.5 py-1 text-[12.5px] font-medium text-teal-dark hover:bg-[#e1f1f2] transition-colors duration-150 tabular-nums"
                                        >
                                            <span>{{ $album->photos_count }} foto</span>
                                        </a>
                                    </td>

                                    <td class="px-3">
                                        <x-status-badge
                                            :status="$album->status"
                                            :cleared="$album->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </td>

                                    <td class="pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a
                                                href="{{ route('admin.albums.edit', $album) }}"
                                                class="admin-action-btn"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                                </svg>
                                                <span>Kelola</span>
                                            </a>

                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    name: 'delete-album',
                                                    action: @js(route('admin.albums.destroy', $album)),
                                                    method: 'DELETE',
                                                    title: 'Hapus Album Dokumentasi?',
                                                    message: @js('Album "' . $album->title . '" beserta seluruh ' . $album->photos_count . ' foto WebP (thumbnail, lightbox, dan sampul) di penyimpanan akan dihapus secara permanen.'),
                                                    confirmText: 'Ya, Hapus Album',
                                                })"
                                                aria-label="Hapus album {{ $album->title }}"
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

                @if ($albums->hasPages())
                    <div class="px-5 py-4 sm:px-6 border-t border-navy-900/[0.07] bg-white/30">
                        {{ $albums->links('components.editorial-pagination', [
                            'itemLabel' => 'album',
                            'ariaLabel' => 'Navigasi halaman daftar album admin',
                            'compact' => true,
                        ]) }}
                    </div>
                @endif
            @else
                <div class="p-6">
                    @if ($albums->total() > 0 && $albums->currentPage() > $albums->lastPage())
                        <x-empty-state
                            icon="search"
                            title="Halaman tidak ditemukan"
                            :description="'Halaman ' . $albums->currentPage() . ' melebihi total halaman yang tersedia (' . $albums->lastPage() . ' halaman untuk ' . $albums->total() . ' album).'"
                        >
                            <x-button variant="primary" size="sm" :href="$albums->url($albums->lastPage())">
                                Kembali ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($hasActiveFilters)
                        <x-empty-state
                            icon="search"
                            title="Album tidak ditemukan"
                            description="Tidak ada album dokumentasi yang cocok dengan kata kunci atau filter yang dipilih."
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.albums.index')">
                                Reset Semua Filter
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            icon="photo"
                            title="Belum ada album dokumentasi"
                            description="Buat album kegiatan pertama untuk mulai mengunggah dan mengelola arsip foto WebP terstruktur."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.albums.create')">
                                + Buat Album Pertama
                            </x-button>
                        </x-empty-state>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection

@push('modals')
    <x-confirm-modal name="delete-album" />
@endpush
