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
        $hasNarrowingFilters = $filters['search'] !== ''
            || $filters['category_id'] !== null
            || $filters['status'] !== '';

        $hasActiveFilters = $hasNarrowingFilters
            || $filters['sort'] !== 'desc'
            || $filters['per_page'] !== $defaultPerPage;

        $statusTabs = [
            ['value' => '', 'label' => 'Semua'],
            ['value' => 'published', 'label' => 'Publik'],
            ['value' => 'draft', 'label' => 'Draft'],
            ['value' => 'pending_clearance', 'label' => 'Belum Izin'],
        ];

        $buildTabUrl = static function (string $statusValue) use ($filters): string {
            $params = array_filter([
                'search' => $filters['search'] !== '' ? $filters['search'] : null,
                'category_id' => $filters['category_id'],
                'status' => $statusValue !== '' ? $statusValue : null,
                'sort' => $filters['sort'] !== 'desc' ? $filters['sort'] : null,
                'per_page' => $filters['per_page'],
            ], static fn ($value) => $value !== null && $value !== '');

            return route('admin.albums.index', $params);
        };

        $nextSort = $filters['sort'] === 'desc' ? 'asc' : 'desc';
        $toggleSortUrl = route('admin.albums.index', array_filter([
            'search' => $filters['search'] !== '' ? $filters['search'] : null,
            'category_id' => $filters['category_id'],
            'status' => $filters['status'] !== '' ? $filters['status'] : null,
            'sort' => $nextSort !== 'desc' ? $nextSort : null,
            'per_page' => $filters['per_page'],
        ], static fn ($value) => $value !== null && $value !== ''));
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
            {{-- Header Card + Segmented Status Tabs --}}
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.06] flex flex-col gap-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <h2 id="heading-album-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Daftar Album
                        </h2>
                        <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 tabular-nums">
                            {{ number_format($albums->total(), 0, ',', '.') }}
                        </span>
                    </div>

                    <nav aria-label="Filter cepat status album" class="admin-segmented overflow-x-auto max-w-full self-start md:self-auto">
                        @foreach ($statusTabs as $tab)
                            @php
                                $isActiveTab = $filters['status'] === $tab['value'];
                            @endphp
                            <a
                                href="{{ $buildTabUrl($tab['value']) }}"
                                @if ($isActiveTab) aria-current="true" @endif
                                class="admin-filter-tab {{ $isActiveTab ? 'is-active' : '' }}"
                            >
                                {{ $tab['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>

                {{-- Filter Toolbar --}}
                <form method="GET" action="{{ route('admin.albums.index') }}" class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                    @if ($filters['status'] !== '')
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    @endif

                    <div class="relative flex-1 min-w-0">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="album-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            aria-label="Cari album"
                            placeholder="Cari judul, slug, atau fotografer..."
                            class="editorial-field !rounded-full min-h-[38px] pl-9 pr-4 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <div class="flex flex-wrap xl:flex-nowrap items-center gap-2">
                        <select
                            id="album-category-filter"
                            name="category_id"
                            aria-label="Filter kategori"
                            class="editorial-field !rounded-full w-full sm:w-[186px] min-h-[38px] px-3.5 py-1.5 pr-8 text-[13.5px]"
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

                        <select
                            id="album-sort"
                            name="sort"
                            aria-label="Urutkan berdasarkan tanggal"
                            @change="$el.form?.requestSubmit ? $el.form.requestSubmit() : $el.form?.submit()"
                            class="editorial-field !rounded-full w-[calc(50%-0.25rem)] sm:w-[164px] shrink-0 min-h-[38px] px-3.5 py-1.5 pr-8 text-[13.5px]"
                        >
                            <option value="desc" @selected($filters['sort'] === 'desc')>Urutan: Terbaru</option>
                            <option value="asc" @selected($filters['sort'] === 'asc')>Urutan: Terlama</option>
                        </select>

                        <select
                            id="album-per-page"
                            name="per_page"
                            aria-label="Jumlah baris per halaman"
                            class="editorial-field !rounded-full w-[calc(50%-0.25rem)] sm:w-[120px] shrink-0 min-h-[38px] px-3.5 py-1.5 pr-8 text-[13.5px] tabular-nums"
                        >
                            @foreach ($perPageOptions as $option)
                                <option value="{{ $option }}" @selected($filters['per_page'] === $option)>
                                    {{ $option }} baris
                                </option>
                            @endforeach
                        </select>

                        <x-button type="submit" variant="secondary" size="sm" class="min-h-[38px] shrink-0">
                            Terapkan
                        </x-button>

                        @if ($hasActiveFilters)
                            <x-button variant="ghost" size="sm" :href="route('admin.albums.index')" class="min-h-[38px] shrink-0">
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
                                <x-admin-date-sort-header :href="$toggleSortUrl" :sort="$filters['sort']" label="Tanggal" />
                                <th scope="col" class="px-3">Foto</th>
                                <th scope="col" class="px-3">Status</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($albums as $album)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 min-w-[300px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.albums.edit', $album) }}"
                                                class="admin-thumb shrink-0 flex items-center justify-center w-[76px] aspect-editorial-card group"
                                                tabindex="-1"
                                                aria-hidden="true"
                                            >
                                                @if ($album->cover_url)
                                                    <img
                                                        src="{{ $album->cover_url }}"
                                                        alt=""
                                                        width="76"
                                                        height="57"
                                                        loading="lazy"
                                                        decoding="async"
                                                        class="h-full w-full object-cover"
                                                    >
                                                @else
                                                    <svg class="h-5 w-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                        <circle cx="8.5" cy="10" r="1.5"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                                    </svg>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-0.5">
                                                <a
                                                    href="{{ route('admin.albums.edit', $album) }}"
                                                    class="block font-semibold text-navy-950 hover:text-navy-700 leading-snug line-clamp-2 transition-colors"
                                                >
                                                    {{ $album->title }}
                                                </a>
                                                <p class="text-[12px] text-slate-500 truncate max-w-[360px]" title="{{ $album->slug }}">
                                                    {{ $album->slug }}@if (is_string($album->photographer) && trim($album->photographer) !== '') &middot; {{ $album->photographer }}@endif
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-700">
                                        {{ $album->category?->name ?? '-' }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-600 tabular-nums">
                                        @if ($album->formatted_event_date)
                                            <span>{{ $album->formatted_event_date }}</span>
                                        @else
                                            <span class="text-slate-400">Belum diatur</span>
                                        @endif
                                    </td>

                                    <td class="px-3 whitespace-nowrap tabular-nums">
                                        <a
                                            href="{{ route('admin.albums.edit', $album) }}#kelola-foto"
                                            class="font-medium text-navy-900 hover:underline underline-offset-2"
                                        >
                                            {{ $album->photos_count }} foto
                                        </a>
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <x-status-badge
                                            :status="$album->status"
                                            :cleared="$album->is_cleared_for_public"
                                            :stacked="true"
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
                    @elseif ($hasNarrowingFilters)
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
