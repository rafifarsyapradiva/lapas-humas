@extends('layouts.admin')

@section('page_title', 'Highlight Instagram')
@section('page_subtitle', 'Kurasi postingan pilihan untuk ditampilkan di portal dokumentasi.')

@section('header_actions')
    <x-button
        variant="outline"
        size="sm"
        :href="route('instagram.index')"
        target="_blank"
        rel="noopener noreferrer"
    >
        Lihat Publik
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.instagram.create')">
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
        </svg>
        <span>Tambah Highlight</span>
    </x-button>
@endsection

@section('content')
    @php
        use Illuminate\Support\Str;

        $instagramHandle = trim((string) site_setting('instagram_handle', '@lapasperempuansemarang')) ?: '@lapasperempuansemarang';
        $instagramProfileUrl = trim((string) site_setting('instagram_url', 'https://www.instagram.com/lapasperempuansemarang/')) ?: 'https://www.instagram.com/lapasperempuansemarang/';

        $hasActiveFilters = $filters['search'] !== ''
            || $filters['post_type'] !== ''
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
                'post_type' => $filters['post_type'] !== '' ? $filters['post_type'] : null,
                'status' => $statusValue !== '' ? $statusValue : null,
                'per_page' => $filters['per_page'],
            ], static fn ($value) => $value !== null && $value !== '');

            return route('admin.instagram.index', $params);
        };

        $formatShortPermalink = static function (string $url): string {
            $clean = preg_replace('#^https?://(?:www\.)?#i', '', $url) ?? $url;
            $clean = strtok($clean, '?') ?: $clean;
            return rtrim($clean, '/');
        };
    @endphp

    <div
        x-data="{
            viewMode: 'table',
            init() {
                try {
                    const saved = localStorage.getItem('admin_ig_view_mode');
                    if (saved === 'grid' || saved === 'table') {
                        this.viewMode = saved;
                    }
                } catch {}
            },
            setView(mode) {
                this.viewMode = mode;
                try {
                    localStorage.setItem('admin_ig_view_mode', mode);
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

        {{-- Account Strip (Compact Professional Instagram Header) --}}
        <div class="admin-stat-tile px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <span class="shrink-0 inline-flex h-11 w-11 items-center justify-center rounded-full bg-white ring-2 ring-navy-900/10 p-1 shadow-xs">
                    <img
                        src="{{ site_logo_url() }}"
                        alt="Logo {{ $instagramHandle }}"
                        class="h-full w-full object-contain rounded-full"
                    >
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <p class="text-[14.5px] font-semibold text-navy-950 truncate leading-tight">
                            {{ $instagramHandle }}
                        </p>
                        <span class="inline-flex items-center rounded-full bg-navy-50 px-2 py-0.5 text-[11px] font-medium text-navy-800 ring-1 ring-inset ring-navy-900/10">
                            Resmi
                        </span>
                    </div>
                    <p class="mt-0.5 text-[12.5px] text-slate-500 leading-snug">
                        <span class="font-semibold text-navy-900 tabular-nums">{{ number_format($highlights->total(), 0, ',', '.') }}</span>
                        highlight sesuai filter &middot; Thumbnail disimpan lokal (WebP 4:5)
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 self-start sm:self-center shrink-0">
                <a
                    href="{{ $instagramProfileUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="admin-glass-pill-btn inline-flex items-center gap-1.5 min-h-[34px] px-3 text-[12.5px] font-medium text-navy-900"
                >
                    <svg class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                        <circle cx="12" cy="12" r="4"/>
                        <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                    </svg>
                    <span>Buka Akun</span>
                </a>

                {{-- View Mode Switcher: Table vs Grid Preview --}}
                <div class="admin-segmented" role="group" aria-label="Pilih tampilan daftar highlight">
                    <button
                        type="button"
                        @click="setView('table')"
                        :aria-pressed="(viewMode === 'table').toString()"
                        :class="viewMode === 'table' ? 'is-active' : ''"
                        class="admin-filter-tab gap-1.5 cursor-pointer"
                        title="Tampilan Tabel"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <span class="hidden md:inline">Tabel</span>
                    </button>
                    <button
                        type="button"
                        @click="setView('grid')"
                        :aria-pressed="(viewMode === 'grid').toString()"
                        :class="viewMode === 'grid' ? 'is-active' : ''"
                        class="admin-filter-tab gap-1.5 cursor-pointer"
                        title="Tampilan Grid Instagram"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                        <span class="hidden md:inline">Grid</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Daftar Highlight + Filter --}}
        <section aria-labelledby="heading-instagram-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.06] flex flex-col gap-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <h2 id="heading-instagram-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                            Daftar Highlight
                        </h2>
                        <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 tabular-nums">
                            {{ number_format($highlights->total(), 0, ',', '.') }}
                        </span>
                    </div>

                    <nav aria-label="Filter cepat status highlight Instagram" class="admin-segmented overflow-x-auto max-w-full self-start md:self-auto">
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

                <form method="GET" action="{{ route('admin.instagram.index') }}" class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                    @if ($filters['status'] !== '')
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    @endif

                    <div class="relative flex-1 min-w-0">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="instagram-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            aria-label="Cari postingan Instagram"
                            placeholder="Cari caption atau URL postingan..."
                            class="editorial-field min-h-[38px] pl-9 pr-3 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <select
                            id="instagram-type-filter"
                            name="post_type"
                            aria-label="Filter tipe konten"
                            class="editorial-field sm:w-[155px] min-h-[38px] px-3 py-1.5 pr-8 text-[13.5px]"
                        >
                            <option value="">Semua Tipe</option>
                            @foreach ($postTypes as $type)
                                <option
                                    value="{{ $type->value }}"
                                    @selected($filters['post_type'] === $type->value)
                                >
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>

                        <select
                            id="instagram-per-page"
                            name="per_page"
                            aria-label="Jumlah baris per halaman"
                            class="editorial-field w-[120px] shrink-0 min-h-[38px] px-3 py-1.5 pr-8 text-[13.5px] tabular-nums"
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
                            <x-button variant="ghost" size="sm" :href="route('admin.instagram.index')" class="min-h-[38px] shrink-0">
                                Reset
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>

            @if ($highlights->isNotEmpty())
                {{-- Table View --}}
                <div x-show="viewMode === 'table'" class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6 w-20 text-center">Urutan</th>
                                <th scope="col" class="px-3">Postingan</th>
                                <th scope="col" class="px-3">Tipe</th>
                                <th scope="col" class="px-3">Tanggal</th>
                                <th scope="col" class="px-3">Status</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($highlights as $item)
                                @php
                                    $shortUrl = $formatShortPermalink($item->post_url);
                                @endphp
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 text-center">
                                        <span class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-navy-900/[0.045] px-1.5 text-[12.5px] font-semibold text-slate-600 tabular-nums">
                                            {{ $item->sort_order }}
                                        </span>
                                    </td>

                                    <td class="px-3 min-w-[280px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.instagram.edit', $item) }}"
                                                class="admin-thumb shrink-0 flex items-center justify-center w-14 aspect-instagram group"
                                                tabindex="-1"
                                                aria-hidden="true"
                                            >
                                                @if ($item->thumbnail_url)
                                                    <img
                                                        src="{{ $item->thumbnail_url }}"
                                                        alt=""
                                                        loading="lazy"
                                                        class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                                    >
                                                @else
                                                    <svg class="h-5 w-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                                                        <circle cx="12" cy="12" r="4"/>
                                                    </svg>
                                                @endif
                                                @if ($item->post_type->value === 'reels')
                                                    <span class="absolute top-1 right-1 inline-flex h-4 w-4 items-center justify-center rounded-full bg-slate-950/65 text-white">
                                                        <svg class="h-2.5 w-2.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                                    </span>
                                                @elseif ($item->post_type->value === 'carousel')
                                                    <span class="absolute top-1 right-1 inline-flex h-4 w-4 items-center justify-center rounded-full bg-slate-950/65 text-white">
                                                        <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="7" y="7" width="12" height="12" rx="2"/><path d="M5 15V7a2 2 0 012-2h8"/></svg>
                                                    </span>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-1">
                                                <a
                                                    href="{{ route('admin.instagram.edit', $item) }}"
                                                    class="block font-semibold text-navy-950 hover:text-navy-700 leading-snug line-clamp-2 transition-colors"
                                                >
                                                    {{ $item->caption ? Str::limit($item->caption, 110) : 'Tanpa caption' }}
                                                </a>

                                                <a
                                                    href="{{ $item->post_url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 text-[12px] text-slate-500 hover:text-navy-900 max-w-[320px] transition-colors"
                                                    title="{{ $item->post_url }}"
                                                >
                                                    <span class="truncate">{{ $shortUrl }}</span>
                                                    <svg class="h-3 w-3 shrink-0 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                                    </svg>
                                                </a>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <x-status-badge :status="$item->post_type" size="sm" />
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-600 tabular-nums text-[13px]">
                                        {{ $item->formatted_posted_at ?? '-' }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <x-status-badge
                                            :status="$item->status"
                                            :cleared="$item->is_cleared_for_public"
                                            :stacked="true"
                                            size="sm"
                                        />
                                    </td>

                                    <td class="pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('admin.instagram.edit', $item) }}"
                                                class="admin-action-link"
                                            >
                                                Edit
                                            </a>

                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    name: 'delete-instagram',
                                                    action: @js(route('admin.instagram.destroy', $item)),
                                                    method: 'DELETE',
                                                    title: 'Hapus Highlight?',
                                                    message: @js('Highlight Instagram ini beserta file thumbnail lokalnya akan dihapus permanen.'),
                                                    confirmText: 'Hapus',
                                                })"
                                                aria-label="Hapus highlight Instagram urutan {{ $item->sort_order }}"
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

                {{-- Professional Instagram Feed Grid Preview --}}
                <div x-show="viewMode === 'grid'" x-cloak class="p-5 sm:p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach ($highlights as $item)
                            @php
                                $shortUrl = $formatShortPermalink($item->post_url);
                            @endphp
                            <article class="admin-ig-grid-card flex flex-col">
                                {{-- Card Header --}}
                                <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 border-b border-navy-900/[0.06]">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-navy-50 text-[10px] font-bold text-navy-900 tabular-nums">
                                            {{ $item->sort_order }}
                                        </span>
                                        <span class="text-[12.5px] font-semibold text-navy-950 truncate">
                                            {{ $instagramHandle }}
                                        </span>
                                    </div>
                                    <x-status-badge :status="$item->post_type" size="sm" />
                                </div>

                                {{-- 4:5 Media Frame --}}
                                <a
                                    href="{{ route('admin.instagram.edit', $item) }}"
                                    class="relative block aspect-instagram bg-slate-100 overflow-hidden group"
                                >
                                    @if ($item->thumbnail_url)
                                        <img
                                            src="{{ $item->thumbnail_url }}"
                                            alt="{{ $item->caption ? Str::limit($item->caption, 80) : 'Highlight Instagram' }}"
                                            loading="lazy"
                                            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-103"
                                        >
                                    @else
                                        <div class="h-full w-full flex items-center justify-center text-slate-400">
                                            <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                                <circle cx="12" cy="12" r="4"/>
                                            </svg>
                                        </div>
                                    @endif

                                    @if ($item->formatted_posted_at)
                                        <span class="absolute bottom-2.5 left-2.5 inline-flex items-center rounded-full bg-slate-950/60 backdrop-blur-xs px-2.5 py-0.5 text-[11px] font-medium text-white tabular-nums">
                                            {{ $item->formatted_posted_at }}
                                        </span>
                                    @endif
                                </a>

                                {{-- Card Body --}}
                                <div class="p-3.5 flex-1 flex flex-col gap-3">
                                    <p class="text-[13px] text-slate-700 leading-relaxed line-clamp-2 min-h-[2.6rem]">
                                        {{ $item->caption ?: 'Tanpa caption' }}
                                    </p>

                                    <div class="pt-0.5">
                                        <x-status-badge
                                            :status="$item->status"
                                            :cleared="$item->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </div>

                                    <div class="mt-auto pt-2.5 border-t border-navy-900/[0.06] flex items-center justify-between gap-2">
                                        <a
                                            href="{{ $item->post_url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 text-[12px] font-medium text-slate-500 hover:text-navy-900 truncate transition-colors"
                                            title="{{ $shortUrl }}"
                                        >
                                            <span>Instagram</span>
                                            <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                            </svg>
                                        </a>

                                        <div class="inline-flex items-center gap-1 shrink-0">
                                            <a
                                                href="{{ route('admin.instagram.edit', $item) }}"
                                                class="admin-action-link"
                                            >
                                                Edit
                                            </a>
                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    name: 'delete-instagram',
                                                    action: @js(route('admin.instagram.destroy', $item)),
                                                    method: 'DELETE',
                                                    title: 'Hapus Highlight?',
                                                    message: @js('Highlight Instagram ini beserta file thumbnail lokalnya akan dihapus permanen.'),
                                                    confirmText: 'Hapus',
                                                })"
                                                aria-label="Hapus highlight Instagram urutan {{ $item->sort_order }}"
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

                @if ($highlights->hasPages())
                    <div class="px-5 py-3.5 sm:px-6 border-t border-navy-900/[0.06]">
                        {{ $highlights->links('components.editorial-pagination', [
                            'itemLabel' => 'highlight',
                            'ariaLabel' => 'Navigasi halaman daftar highlight Instagram admin',
                            'compact' => true,
                        ]) }}
                    </div>
                @endif
            @else
                <div class="p-6">
                    @if ($highlights->total() > 0 && $highlights->currentPage() > $highlights->lastPage())
                        <x-empty-state
                            title="Halaman tidak ditemukan"
                            :description="'Total tersedia ' . $highlights->lastPage() . ' halaman.'"
                        >
                            <x-button variant="primary" size="sm" :href="$highlights->url($highlights->lastPage())">
                                Ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($hasActiveFilters)
                        <x-empty-state
                            title="Highlight tidak ditemukan"
                            description="Tidak ada postingan yang cocok dengan filter saat ini."
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.instagram.index')">
                                Reset Filter
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            title="Belum ada highlight Instagram"
                            description="Tambahkan postingan pilihan dari {{ $instagramHandle }}."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.instagram.create')">
                                Tambah Highlight
                            </x-button>
                        </x-empty-state>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection

@push('modals')
    <x-confirm-modal name="delete-instagram" />
@endpush
