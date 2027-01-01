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
        $hasNarrowingFilters = $filters['search'] !== ''
            || $filters['category_label'] !== ''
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
                'category_label' => $filters['category_label'] !== '' ? $filters['category_label'] : null,
                'status' => $statusValue !== '' ? $statusValue : null,
                'sort' => $filters['sort'] !== 'desc' ? $filters['sort'] : null,
                'per_page' => $filters['per_page'],
            ], static fn ($value) => $value !== null && $value !== '');

            return route('admin.videos.index', $params);
        };

        $nextSort = $filters['sort'] === 'desc' ? 'asc' : 'desc';
        $toggleSortUrl = route('admin.videos.index', array_filter([
            'search' => $filters['search'] !== '' ? $filters['search'] : null,
            'category_label' => $filters['category_label'] !== '' ? $filters['category_label'] : null,
            'status' => $filters['status'] !== '' ? $filters['status'] : null,
            'sort' => $nextSort !== 'desc' ? $nextSort : null,
            'per_page' => $filters['per_page'],
        ], static fn ($value) => $value !== null && $value !== ''));
    @endphp

    <div
        x-data="{
            viewMode: 'table',
            init() {
                try {
                    const saved = localStorage.getItem('admin_video_view_mode');
                    if (saved === 'grid' || saved === 'table') {
                        this.viewMode = saved;
                    }
                } catch {}
            },
            setView(mode) {
                this.viewMode = mode;
                try {
                    localStorage.setItem('admin_video_view_mode', mode);
                } catch {}
            }
        }"
        class="space-y-5"
    >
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
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.06] flex flex-col gap-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <h2 id="heading-video-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Daftar Video
                        </h2>
                        <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 tabular-nums">
                            {{ number_format($videos->total(), 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 self-start md:self-auto">
                        <nav aria-label="Filter cepat status video" class="admin-segmented overflow-x-auto max-w-full">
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

                        <div class="admin-segmented" role="group" aria-label="Pilih tampilan daftar video">
                            <button
                                type="button"
                                @click="setView('table')"
                                :aria-pressed="(viewMode === 'table').toString()"
                                :class="viewMode === 'table' ? 'is-active' : ''"
                                class="admin-filter-tab px-2 cursor-pointer"
                                title="Tampilan Tabel"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                                </svg>
                                <span class="sr-only">Tabel</span>
                            </button>
                            <button
                                type="button"
                                @click="setView('grid')"
                                :aria-pressed="(viewMode === 'grid').toString()"
                                :class="viewMode === 'grid' ? 'is-active' : ''"
                                class="admin-filter-tab px-2 cursor-pointer"
                                title="Tampilan Grid"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                                </svg>
                                <span class="sr-only">Grid</span>
                            </button>
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.videos.index') }}" class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                    @if ($filters['status'] !== '')
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    @endif

                    <div class="relative flex-1 min-w-0">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="video-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            aria-label="Cari video"
                            placeholder="Cari judul atau kategori..."
                            class="editorial-field !rounded-full min-h-[38px] pl-9 pr-4 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <div class="flex flex-wrap xl:flex-nowrap items-center gap-2">
                        <select
                            id="video-category-filter"
                            name="category_label"
                            aria-label="Filter kategori video"
                            class="editorial-field !rounded-full w-full sm:w-[176px] min-h-[38px] px-3.5 py-1.5 pr-8 text-[13.5px]"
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

                        <select
                            id="video-sort"
                            name="sort"
                            aria-label="Urutkan berdasarkan tanggal"
                            @change="$el.form?.requestSubmit ? $el.form.requestSubmit() : $el.form?.submit()"
                            class="editorial-field !rounded-full w-[calc(50%-0.25rem)] sm:w-[164px] shrink-0 min-h-[38px] px-3.5 py-1.5 pr-8 text-[13.5px]"
                        >
                            <option value="desc" @selected($filters['sort'] === 'desc')>Urutan: Terbaru</option>
                            <option value="asc" @selected($filters['sort'] === 'asc')>Urutan: Terlama</option>
                        </select>

                        <select
                            id="video-per-page"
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
                            <x-button variant="ghost" size="sm" :href="route('admin.videos.index')" class="min-h-[38px] shrink-0">
                                Reset
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>

            @if ($videos->isNotEmpty())
                {{-- Table View --}}
                <div x-show="viewMode === 'table'" class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6 w-20 text-center">Urutan</th>
                                <th scope="col" class="px-3">Video</th>
                                <th scope="col" class="px-3">Kategori</th>
                                <x-admin-date-sort-header :href="$toggleSortUrl" :sort="$filters['sort']" label="Tanggal" />
                                <th scope="col" class="px-3">Status</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($videos as $video)
                                @php
                                    $metaParts = array_filter([
                                        $video->provider_label ?? $video->slug,
                                        ($video->has_local_video && $video->provider_label !== 'Video Lokal') ? 'MP4 Lokal' : null,
                                    ], static fn (?string $part): bool => $part !== null && $part !== '');
                                @endphp
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 text-center text-slate-500 tabular-nums">
                                        {{ $video->sort_order }}
                                    </td>

                                    <td class="px-3 min-w-[280px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="admin-thumb shrink-0 flex items-center justify-center w-14 aspect-[9/16] {{ $video->thumbnail_url ? 'bg-slate-900' : '' }}"
                                                tabindex="-1"
                                                aria-hidden="true"
                                            >
                                                @if ($video->thumbnail_url)
                                                    <img
                                                        src="{{ $video->thumbnail_url }}"
                                                        alt=""
                                                        width="56"
                                                        height="100"
                                                        loading="lazy"
                                                        decoding="async"
                                                        class="h-full w-full object-cover"
                                                    >
                                                @else
                                                    <svg class="h-5 w-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                                                    </svg>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-0.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a
                                                        href="{{ route('admin.videos.edit', $video) }}"
                                                        class="font-semibold text-navy-950 hover:text-navy-700 leading-snug line-clamp-2 transition-colors"
                                                    >
                                                        {{ $video->title }}
                                                    </a>

                                                    @if ($video->is_featured)
                                                        <x-status-badge status="featured" size="sm">Video Unggulan</x-status-badge>
                                                    @endif
                                                </div>

                                                <p class="text-[12px] text-slate-500 truncate max-w-[360px]">
                                                    {{ implode(' · ', $metaParts) }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-700">
                                        {{ is_string($video->category_label) && trim($video->category_label) !== '' ? $video->category_label : '-' }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-600 tabular-nums text-[13px]">
                                        @if ($video->video_date)
                                            <span>{{ $video->video_date->translatedFormat('d F Y') }}</span>
                                        @elseif ($video->created_at)
                                            <span>{{ $video->created_at->translatedFormat('d F Y') }}</span>
                                            <span class="block text-[11px] text-slate-400">Tanggal input</span>
                                        @else
                                            <span class="text-slate-400">Belum diatur</span>
                                        @endif
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <x-status-badge
                                            :status="$video->status"
                                            :cleared="$video->is_cleared_for_public"
                                            :stacked="true"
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

                {{-- Grid View (lazy-mounted via x-if so inactive grid adds 0 DOM nodes & 0 extra img elements) --}}
                <template x-if="viewMode === 'grid'">
                <div class="p-5 sm:p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach ($videos as $video)
                            @php
                                $hasCategory = is_string($video->category_label) && trim($video->category_label) !== '';
                                $sourceLabel = $video->provider_label ?? 'Video';
                                if ($video->has_local_video && $video->provider_label !== 'Video Lokal') {
                                    $sourceLabel .= ' · MP4 Lokal';
                                }
                            @endphp
                            <article class="admin-ig-grid-card flex flex-col">
                                <a
                                    href="{{ route('admin.videos.edit', $video) }}"
                                    class="relative block aspect-[9/16] overflow-hidden {{ $video->thumbnail_url ? 'bg-slate-900' : 'bg-slate-100' }}"
                                >
                                    @if ($video->thumbnail_url)
                                        <img
                                            src="{{ $video->thumbnail_url }}"
                                            alt="{{ $video->title }}"
                                            width="320"
                                            height="569"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-full w-full object-cover"
                                        >
                                    @else
                                        <div class="h-full w-full flex items-center justify-center text-slate-400">
                                            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                                            </svg>
                                        </div>
                                    @endif
                                </a>

                                <div class="p-3.5 flex-1 flex flex-col gap-2">
                                    <div class="flex items-center justify-between gap-2 text-[12px] text-slate-500">
                                        <span class="truncate">{{ $sourceLabel }}</span>
                                        <span class="tabular-nums shrink-0">#{{ $video->sort_order }}</span>
                                    </div>

                                    <div class="space-y-1">
                                        <a
                                            href="{{ route('admin.videos.edit', $video) }}"
                                            class="block text-[14px] font-semibold text-navy-950 hover:text-navy-700 leading-snug line-clamp-2 transition-colors"
                                        >
                                            {{ $video->title }}
                                        </a>

                                        @if ($hasCategory || $video->formatted_video_date || $video->is_featured)
                                            <p class="text-[12px] text-slate-500 truncate">
                                                {{ implode(' · ', array_filter([
                                                    $video->is_featured ? 'Unggulan' : null,
                                                    $hasCategory ? trim($video->category_label) : null,
                                                    $video->formatted_video_date,
                                                ])) }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="mt-auto pt-2.5 border-t border-navy-900/[0.06] flex items-center justify-between gap-2">
                                        <x-status-badge
                                            :status="$video->status"
                                            :cleared="$video->is_cleared_for_public"
                                            size="sm"
                                        />

                                        <div class="inline-flex items-center gap-0.5 shrink-0">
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
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
                </template>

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
                    @elseif ($hasNarrowingFilters)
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
