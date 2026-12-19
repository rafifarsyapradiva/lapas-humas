@extends('layouts.admin')

@section('page_title', 'Album & Foto')
@section('page_subtitle', 'Kelola album dokumentasi kegiatan, verifikasi izin publikasi, dan arsip foto WebP.')

@section('header_actions')
    <x-button
        variant="outline"
        size="sm"
        :href="route('gallery.index')"
        target="_blank"
        rel="noopener noreferrer"
    >
        <span>Lihat Halaman Publik</span>
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
        </svg>
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.albums.create')">
        + Buat Album Baru
    </x-button>
@endsection

@section('content')
    @php
        $hasActiveFilters = $filters['search'] !== ''
            || $filters['category_id'] !== null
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
        <section aria-label="Pencarian dan filter album" class="rounded-lg border border-hairline bg-surface p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.albums.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label for="album-search" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Cari Album
                    </label>
                    <input
                        id="album-search"
                        name="search"
                        type="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Judul acara, slug, fotografer, atau deskripsi..."
                        class="editorial-field px-3.5 py-2.5 text-[15px] placeholder:text-ink-muted/70"
                    >
                </div>

                <div class="md:col-span-2">
                    <label for="album-category-filter" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Kategori
                    </label>
                    <select
                        id="album-category-filter"
                        name="category_id"
                        class="editorial-field px-3.5 py-2.5 pr-10 text-[15px]"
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
                    <label for="album-status-filter" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Status
                    </label>
                    <select
                        id="album-status-filter"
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
                    <label for="album-per-page" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Per Halaman
                    </label>
                    <select
                        id="album-per-page"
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
                        <x-button variant="secondary" size="md" :href="route('admin.albums.index')" title="Reset semua filter">
                            Reset
                        </x-button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Album --}}
        <section aria-labelledby="heading-album-list" class="rounded-lg border border-hairline bg-surface overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-hairline flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="heading-album-list" class="font-editorial text-xl font-medium text-navy-900">
                        Daftar Album Dokumentasi
                    </h2>
                    <p class="mt-0.5 text-[13px] text-ink-muted">
                        @if ($albums->isNotEmpty())
                            Menampilkan {{ $albums->firstItem() }}–{{ $albums->lastItem() }} dari {{ $albums->total() }} album (terbaru berdasarkan tanggal kegiatan).
                        @elseif ($albums->total() > 0 && $albums->currentPage() > $albums->lastPage())
                            Halaman {{ $albums->currentPage() }} melebihi batas halaman yang tersedia (total {{ $albums->lastPage() }} halaman, {{ $albums->total() }} album).
                        @else
                            Belum ada album yang sesuai dengan filter saat ini.
                        @endif
                    </p>
                </div>
                @if ($albums->hasPages() && $albums->isNotEmpty())
                    <span class="inline-flex items-center self-start sm:self-center rounded-full border border-hairline bg-warm-paper px-3 py-1 text-[12px] font-medium text-navy-900 tabular-nums whitespace-nowrap">
                        Halaman {{ $albums->currentPage() }} dari {{ $albums->lastPage() }}
                    </span>
                @endif
            </div>

            @if ($albums->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline bg-warm-paper/80 text-[13px] font-medium text-ink-muted">
                                <th scope="col" class="py-3.5 pl-5 pr-3 sm:pl-6">Album Kegiatan</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Kategori</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Tanggal Acara</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Foto</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Status &amp; Izin</th>
                                <th scope="col" class="py-3.5 pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline text-[14px]">
                            @foreach ($albums as $album)
                                <tr class="hover:bg-warm-paper/55 transition-colors duration-150">
                                    <td class="py-4 pl-5 pr-3 sm:pl-6 align-top min-w-[290px]">
                                        <div class="flex items-start gap-3.5">
                                            <a
                                                href="{{ route('admin.albums.edit', $album) }}"
                                                class="shrink-0 block w-20 aspect-editorial-card rounded-md overflow-hidden border border-hairline bg-warm-stone"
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
                                                    <span class="h-full w-full flex items-center justify-center text-ink-muted/60">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                            <circle cx="8.5" cy="10" r="1.5"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                                        </svg>
                                                    </span>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-1">
                                                <a
                                                    href="{{ route('admin.albums.edit', $album) }}"
                                                    class="block text-[15px] font-medium text-navy-900 hover:text-navy-700 leading-snug"
                                                >
                                                    {{ $album->title }}
                                                </a>
                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12px] text-ink-muted">
                                                    <span class="font-mono truncate max-w-[220px]" title="{{ $album->slug }}">{{ $album->slug }}</span>
                                                    @if (is_string($album->photographer) && trim($album->photographer) !== '')
                                                        <span aria-hidden="true">&middot;</span>
                                                        <span class="truncate max-w-[180px]">{{ $album->photographer }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="py-4 px-3 align-top whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md border border-hairline bg-warm-paper px-2.5 py-1 text-[13px] font-medium text-ink-700">
                                            {{ $album->category?->name ?? 'Tanpa Kategori' }}
                                        </span>
                                    </td>

                                    <td class="py-4 px-3 align-top whitespace-nowrap text-ink-700">
                                        {{ $album->formatted_event_date ?? '-' }}
                                    </td>

                                    <td class="py-4 px-3 align-top whitespace-nowrap">
                                        <a
                                            href="{{ route('admin.albums.edit', $album) }}#kelola-foto"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-navy-100 bg-navy-50 px-2.5 py-1 text-[13px] font-medium text-navy-900 hover:bg-navy-100 transition-colors duration-150 tabular-nums"
                                        >
                                            <span>{{ $album->photos_count }} foto</span>
                                        </a>
                                    </td>

                                    <td class="py-4 px-3 align-top">
                                        <x-status-badge
                                            :status="$album->status"
                                            :cleared="$album->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </td>

                                    <td class="py-4 pl-3 pr-5 sm:pr-6 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <x-button
                                                variant="outline"
                                                size="sm"
                                                :href="route('admin.albums.edit', $album)"
                                            >
                                                Kelola
                                            </x-button>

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

                @if ($albums->hasPages())
                    <div class="px-5 py-4 sm:px-6 border-t border-hairline bg-warm-paper/40">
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
