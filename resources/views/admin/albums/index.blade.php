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
        Lihat Publik
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.albums.create')">
        Buat Album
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

        {{-- Daftar Album + Filter --}}
        <section aria-labelledby="heading-album-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.06] flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="heading-album-list" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                        Daftar Album
                        <span class="ml-1.5 font-normal text-slate-500 tabular-nums">{{ number_format($albums->total(), 0, ',', '.') }}</span>
                    </h2>
                </div>

                <form method="GET" action="{{ route('admin.albums.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                    <div class="sm:col-span-2 lg:col-span-4">
                        <input
                            id="album-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            aria-label="Cari album"
                            placeholder="Cari judul, slug, atau fotografer..."
                            class="editorial-field min-h-[38px] px-3 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            id="album-category-filter"
                            name="category_id"
                            aria-label="Filter kategori"
                            class="editorial-field min-h-[38px] px-3 py-1.5 pr-8 text-[13.5px]"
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

                    <div class="lg:col-span-2">
                        <select
                            id="album-status-filter"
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
                            id="album-per-page"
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
                            <x-button variant="ghost" size="sm" :href="route('admin.albums.index')" class="min-h-[38px]">
                                Reset
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>

            @if ($albums->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6">Album</th>
                                <th scope="col" class="px-3">Kategori</th>
                                <th scope="col" class="px-3">Tanggal</th>
                                <th scope="col" class="px-3">Foto</th>
                                <th scope="col" class="px-3">Status</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($albums as $album)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 min-w-[290px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.albums.edit', $album) }}"
                                                class="shrink-0 block w-16 aspect-editorial-card rounded-lg overflow-hidden bg-slate-200/70"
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
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-0.5">
                                                <a
                                                    href="{{ route('admin.albums.edit', $album) }}"
                                                    class="block font-medium text-navy-950 hover:text-navy-700 leading-snug transition-colors"
                                                >
                                                    {{ $album->title }}
                                                </a>
                                                <p class="text-[12px] text-slate-500 truncate max-w-[260px]" title="{{ $album->slug }}">
                                                    {{ $album->slug }}@if (is_string($album->photographer) && trim($album->photographer) !== '') &middot; {{ $album->photographer }}@endif
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-700">
                                        {{ $album->category?->name ?? '-' }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-600 tabular-nums">
                                        {{ $album->formatted_event_date ?? '-' }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap tabular-nums">
                                        <a
                                            href="{{ route('admin.albums.edit', $album) }}#kelola-foto"
                                            class="font-medium text-navy-800 hover:text-navy-950 hover:underline underline-offset-2"
                                        >
                                            {{ $album->photos_count }} foto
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
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('admin.albums.edit', $album) }}"
                                                class="admin-action-link"
                                            >
                                                Kelola
                                            </a>

                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    name: 'delete-album',
                                                    action: @js(route('admin.albums.destroy', $album)),
                                                    method: 'DELETE',
                                                    title: 'Hapus Album?',
                                                    message: @js('Album "' . $album->title . '" beserta seluruh ' . $album->photos_count . ' fotonya akan dihapus permanen.'),
                                                    confirmText: 'Hapus',
                                                })"
                                                aria-label="Hapus album {{ $album->title }}"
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

                @if ($albums->hasPages())
                    <div class="px-5 py-3.5 sm:px-6 border-t border-navy-900/[0.06]">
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
                            title="Halaman tidak ditemukan"
                            :description="'Total tersedia ' . $albums->lastPage() . ' halaman.'"
                        >
                            <x-button variant="primary" size="sm" :href="$albums->url($albums->lastPage())">
                                Ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($hasActiveFilters)
                        <x-empty-state
                            title="Album tidak ditemukan"
                            description="Tidak ada album yang cocok dengan filter saat ini."
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.albums.index')">
                                Reset Filter
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            title="Belum ada album"
                            description="Buat album pertama untuk mulai mengunggah foto dokumentasi."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.albums.create')">
                                Buat Album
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
