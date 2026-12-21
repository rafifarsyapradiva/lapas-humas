@extends('layouts.admin')

@section('page_title', 'Galeri Video')

@section('header_actions')
    <a
        href="{{ route('video.index') }}"
        target="_blank"
        rel="noopener noreferrer"
        class="admin-lg-btn-glass min-h-[36px] px-4 text-[13px]"
    >
        Lihat Publik
    </a>

    <a
        href="{{ route('admin.videos.create') }}"
        class="admin-lg-btn-primary min-h-[36px] px-4 text-[13px]"
    >
        Tambah Video
    </a>
@endsection

@section('content')
    @php
        $hasActiveFilters = $filters['search'] !== ''
            || $filters['category_label'] !== ''
            || $filters['status'] !== ''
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
                'per_page' => $filters['per_page'],
            ], static fn ($value) => $value !== null && $value !== '');

            return route('admin.videos.index', $params);
        };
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
        class="admin-lg-stage space-y-5"
    >
        {{-- Ambient Refracting Orbs --}}
        <div class="admin-lg-orbs" aria-hidden="true">
            <span class="admin-lg-orb admin-lg-orb--navy"></span>
            <span class="admin-lg-orb admin-lg-orb--teal"></span>
            <span class="admin-lg-orb admin-lg-orb--gold"></span>
        </div>

        {{-- Inline Flash Notifications --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true" class="rounded-[18px] backdrop-blur-md">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('warning')) && trim((string) session('warning')) !== '')
            <x-alert type="warning" :dismissible="true" class="rounded-[18px] backdrop-blur-md">
                {{ session('warning') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true" class="rounded-[18px] backdrop-blur-md">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Daftar Video + Filter --}}
        <section aria-labelledby="heading-video-list" class="admin-lg-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b admin-lg-divider flex flex-col gap-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <h2 id="heading-video-list" class="text-[16px] font-semibold text-navy-950 tracking-tight">
                            Daftar Video
                        </h2>
                        <span class="inline-flex items-center rounded-full bg-white/70 ring-1 ring-inset ring-navy-900/[0.08] px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 tabular-nums shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]">
                            {{ number_format($videos->total(), 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 self-start md:self-auto">
                        <nav aria-label="Filter cepat status video" class="admin-lg-track overflow-x-auto max-w-full">
                            @foreach ($statusTabs as $tab)
                                @php
                                    $isActiveTab = $filters['status'] === $tab['value'];
                                @endphp
                                <a
                                    href="{{ $buildTabUrl($tab['value']) }}"
                                    @if ($isActiveTab) aria-current="true" @endif
                                    class="admin-lg-tab {{ $isActiveTab ? 'is-active' : '' }}"
                                >
                                    {{ $tab['label'] }}
                                </a>
                            @endforeach
                        </nav>

                        <div class="admin-lg-track" role="group" aria-label="Pilih tampilan daftar video">
                            <button
                                type="button"
                                @click="setView('table')"
                                :aria-pressed="(viewMode === 'table').toString()"
                                :class="viewMode === 'table' ? 'is-active' : ''"
                                class="admin-lg-tab px-2.5 cursor-pointer"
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
                                class="admin-lg-tab px-2.5 cursor-pointer"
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
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="video-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            aria-label="Cari video"
                            placeholder="Cari judul, kategori, atau kreator..."
                            class="editorial-field min-h-[40px] pl-10 pr-3.5 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <select
                            id="video-category-filter"
                            name="category_label"
                            aria-label="Filter kategori video"
                            class="editorial-field sm:w-[180px] min-h-[40px] px-3.5 py-1.5 pr-8 text-[13.5px]"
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
                            id="video-per-page"
                            name="per_page"
                            aria-label="Jumlah baris per halaman"
                            class="editorial-field w-[124px] shrink-0 min-h-[40px] px-3.5 py-1.5 pr-8 text-[13.5px] tabular-nums"
                        >
                            @foreach ($perPageOptions as $option)
                                <option value="{{ $option }}" @selected($filters['per_page'] === $option)>
                                    {{ $option }} baris
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="admin-lg-btn-glass min-h-[40px] px-4 text-[13px] shrink-0">
                            Terapkan
                        </button>

                        @if ($hasActiveFilters)
                            <a href="{{ route('admin.videos.index') }}" class="admin-lg-action min-h-[40px] px-3.5 shrink-0">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($videos->isNotEmpty())
                {{-- Table View --}}
                <div x-show="viewMode === 'table'" class="overflow-x-auto">
                    <table class="admin-lg-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6 w-20 text-center">Urutan</th>
                                <th scope="col" class="px-3">Video</th>
                                <th scope="col" class="px-3">Kategori</th>
                                <th scope="col" class="px-3">Durasi</th>
                                <th scope="col" class="px-3">Status</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($videos as $video)
                                @php
                                    $providerLabel = $video->provider_label ?? 'Video';
                                    $hasExtraLocal = $video->has_local_video && $video->provider_label !== 'Video Lokal';
                                    $hasCreator = is_string($video->creator_role) && trim($video->creator_role) !== '';
                                    $hasCategory = is_string($video->category_label) && trim($video->category_label) !== '';
                                @endphp
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 text-center">
                                        <span class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-full bg-white/65 ring-1 ring-inset ring-navy-900/[0.08] px-2 text-[12px] font-semibold text-navy-900 tabular-nums shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]">
                                            {{ $video->sort_order }}
                                        </span>
                                    </td>

                                    <td class="px-3 min-w-[300px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="relative shrink-0 flex items-center justify-center w-28 aspect-video-stage rounded-[12px] overflow-hidden ring-1 ring-inset ring-white/50 shadow-[0_6px_16px_-10px_rgba(10,25,43,0.45)] group {{ $video->thumbnail_url ? 'bg-slate-950' : 'bg-white/60' }}"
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
                                                    <span class="absolute inset-0 flex items-center justify-center bg-slate-950/0 group-hover:bg-slate-950/30 transition-colors">
                                                        <span class="liquid-glass-play inline-flex h-8 w-8 items-center justify-center rounded-full opacity-0 group-hover:opacity-100 scale-90 group-hover:scale-100 transition-all">
                                                            <svg class="h-3 w-3 ml-0.5" viewBox="0 0 24 24" fill="currentColor">
                                                                <path d="M8 5.5v13l11-6.5L8 5.5z"/>
                                                            </svg>
                                                        </span>
                                                    </span>
                                                @else
                                                    <svg class="h-5 w-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                                                    </svg>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-1">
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

                                                <div class="flex flex-wrap items-center gap-1.5 text-[12px] text-slate-600">
                                                    <span class="inline-flex items-center rounded-full bg-white/75 ring-1 ring-inset ring-navy-900/[0.08] px-2 py-0.5 text-[11px] font-medium text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]">
                                                        {{ $providerLabel }}
                                                    </span>

                                                    @if ($hasExtraLocal)
                                                        <span class="inline-flex items-center rounded-full bg-teal-soft/90 ring-1 ring-inset ring-teal/20 px-2 py-0.5 text-[11px] font-medium text-teal-dark">
                                                            MP4 Lokal
                                                        </span>
                                                    @endif

                                                    @if ($hasCreator)
                                                        <span class="truncate max-w-[260px]">{{ $video->creator_role }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        @if ($hasCategory)
                                            <span class="inline-flex items-center rounded-full bg-white/70 ring-1 ring-inset ring-navy-900/[0.08] px-2.5 py-0.5 text-[12px] font-medium text-slate-700">
                                                {{ $video->category_label }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-700 tabular-nums text-[13px] font-medium">
                                        {{ $video->duration ?: '-' }}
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
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="admin-lg-action"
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
                                                class="admin-lg-action-danger"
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

                {{-- Grid View --}}
                <div x-show="viewMode === 'grid'" x-cloak class="p-5 sm:p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach ($videos as $video)
                            @php
                                $providerLabel = $video->provider_label ?? 'Video';
                                $hasExtraLocal = $video->has_local_video && $video->provider_label !== 'Video Lokal';
                                $hasCreator = is_string($video->creator_role) && trim($video->creator_role) !== '';
                                $hasCategory = is_string($video->category_label) && trim($video->category_label) !== '';
                            @endphp
                            <article class="admin-lg-media-card flex flex-col group">
                                {{-- 16:9 Media Stage --}}
                                <a
                                    href="{{ route('admin.videos.edit', $video) }}"
                                    class="relative block aspect-video-stage overflow-hidden {{ $video->thumbnail_url ? 'bg-slate-950' : 'bg-white/50' }}"
                                >
                                    @if ($video->thumbnail_url)
                                        <img
                                            src="{{ $video->thumbnail_url }}"
                                            alt="{{ $video->title }}"
                                            loading="lazy"
                                            class="h-full w-full object-contain"
                                        >
                                        <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-slate-950/0 group-hover:bg-slate-950/25 transition-colors">
                                            <span class="liquid-glass-play inline-flex h-12 w-12 items-center justify-center rounded-full opacity-90 group-hover:opacity-100 scale-95 group-hover:scale-105 transition-all">
                                                <svg class="h-4.5 w-4.5 ml-0.5" viewBox="0 0 24 24" fill="currentColor">
                                                    <path d="M8 5.5v13l11-6.5L8 5.5z"/>
                                                </svg>
                                            </span>
                                        </span>
                                    @else
                                        <div class="h-full w-full flex items-center justify-center text-slate-400">
                                            <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                                            </svg>
                                        </div>
                                    @endif

                                    @if ($video->is_featured)
                                        <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 rounded-full bg-gold-soft/90 px-2.5 py-0.5 text-[11px] font-semibold text-gold-dark ring-1 ring-inset ring-white/70 shadow-sm backdrop-blur-md">
                                            <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                                            Unggulan
                                        </span>
                                    @endif

                                    <span class="liquid-glass-capsule absolute top-2.5 right-2.5 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                                        #{{ $video->sort_order }}
                                    </span>

                                    @if ($video->duration)
                                        <span class="liquid-glass-capsule absolute bottom-2.5 right-2.5 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                                            {{ $video->duration }}
                                        </span>
                                    @endif
                                </a>

                                {{-- Card Body --}}
                                <div class="p-4 flex-1 flex flex-col gap-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11.5px]">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center rounded-full bg-white/75 ring-1 ring-inset ring-navy-900/[0.08] px-2.5 py-0.5 font-medium text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]">
                                                {{ $providerLabel }}
                                            </span>
                                            @if ($hasExtraLocal)
                                                <span class="inline-flex items-center rounded-full bg-teal-soft/90 ring-1 ring-inset ring-teal/20 px-2 py-0.5 font-medium text-teal-dark">
                                                    MP4 Lokal
                                                </span>
                                            @endif
                                        </div>

                                        @if ($hasCategory)
                                            <span class="text-slate-600 font-medium truncate max-w-[130px]">
                                                {{ $video->category_label }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="space-y-1">
                                        <a
                                            href="{{ route('admin.videos.edit', $video) }}"
                                            class="block text-[14px] font-semibold text-navy-950 hover:text-navy-700 leading-snug line-clamp-2 transition-colors"
                                        >
                                            {{ $video->title }}
                                        </a>
                                        @if ($hasCreator)
                                            <p class="text-[12px] text-slate-600 truncate">
                                                {{ $video->creator_role }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="mt-auto pt-3 border-t admin-lg-divider flex items-center justify-between gap-2">
                                        <x-status-badge
                                            :status="$video->status"
                                            :cleared="$video->is_cleared_for_public"
                                            size="sm"
                                        />

                                        <div class="inline-flex items-center gap-1.5 shrink-0">
                                            <a
                                                href="{{ route('admin.videos.edit', $video) }}"
                                                class="admin-lg-action"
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
                                                class="admin-lg-action-danger"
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

                @if ($videos->hasPages())
                    <div class="px-5 py-3.5 sm:px-6 border-t admin-lg-divider bg-white/25">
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
                            <a href="{{ $videos->url($videos->lastPage()) }}" class="admin-lg-btn-primary min-h-[38px] px-4 text-[13px]">
                                Ke Halaman Terakhir
                            </a>
                        </x-empty-state>
                    @elseif ($hasActiveFilters)
                        <x-empty-state
                            title="Video tidak ditemukan"
                            description="Tidak ada video yang cocok dengan filter saat ini."
                        >
                            <a href="{{ route('admin.videos.index') }}" class="admin-lg-btn-glass min-h-[38px] px-4 text-[13px]">
                                Reset Filter
                            </a>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            title="Belum ada video"
                            description="Tambahkan karya video dari YouTube, Vimeo, atau Instagram."
                        >
                            <a href="{{ route('admin.videos.create') }}" class="admin-lg-btn-primary min-h-[38px] px-4 text-[13px]">
                                Tambah Video
                            </a>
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
