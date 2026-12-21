@extends('layouts.admin')

@section('page_title', 'Highlight Instagram')

@section('header_actions')
    <x-button
        variant="outline"
        size="sm"
        :href="route('instagram.index')"
        target="_blank"
        rel="noopener noreferrer"
    >
        <span>Lihat Publik</span>
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
        </svg>
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.instagram.create')">
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
        </svg>
        <span>Tambah Highlight IG</span>
    </x-button>
@endsection

@section('content')
    @php
        use Illuminate\Support\Str;

        $hasActiveFilters = $filters['search'] !== ''
            || $filters['post_type'] !== ''
            || $filters['status'] !== ''
            || $filters['per_page'] !== $defaultPerPage;
    @endphp

    <div class="space-y-5">
        {{-- Ringkasan Singkat Halaman --}}
        <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-[13.5px] text-slate-600 leading-relaxed">
                Kurasi unggahan @lapasperempuansemarang dengan thumbnail lokal WebP agar grid publik selalu stabil.
            </p>
            <span class="admin-glass-capsule self-start sm:self-center tabular-nums">
                <span class="h-1.5 w-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                <span>{{ number_format($highlights->total(), 0, ',', '.') }} highlight terkurasi</span>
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
        <section aria-label="Pencarian dan filter highlight Instagram" class="admin-card p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.instagram.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label for="instagram-search" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Cari Postingan
                    </label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="instagram-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            placeholder="Cuplikan caption atau URL postingan..."
                            class="editorial-field pl-10 pr-3.5 py-2.5 text-[14px] placeholder:text-slate-400"
                        >
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label for="instagram-type-filter" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Tipe Konten
                    </label>
                    <select
                        id="instagram-type-filter"
                        name="post_type"
                        class="editorial-field px-3.5 py-2.5 pr-9 text-[14px]"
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
                </div>

                <div class="md:col-span-2">
                    <label for="instagram-status-filter" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Status
                    </label>
                    <select
                        id="instagram-status-filter"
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
                    <label for="instagram-per-page" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Tampilkan
                    </label>
                    <select
                        id="instagram-per-page"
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
                        <x-button variant="secondary" size="md" :href="route('admin.instagram.index')" title="Reset semua filter">
                            Reset
                        </x-button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Tabel Daftar Highlight Instagram --}}
        <section aria-labelledby="heading-instagram-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="heading-instagram-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Daftar Highlight Terkurasi
                    </h2>
                    <p class="mt-0.5 text-[12.5px] text-slate-500">
                        @if ($highlights->isNotEmpty())
                            Menampilkan {{ $highlights->firstItem() }}–{{ $highlights->lastItem() }} dari {{ $highlights->total() }} highlight (diurutkan berdasarkan urutan tampil, lalu tanggal posting terbaru).
                        @elseif ($highlights->total() > 0 && $highlights->currentPage() > $highlights->lastPage())
                            Halaman {{ $highlights->currentPage() }} melebihi batas halaman (total {{ $highlights->lastPage() }} halaman, {{ $highlights->total() }} highlight).
                        @else
                            Belum ada highlight Instagram yang sesuai dengan filter saat ini.
                        @endif
                    </p>
                </div>
                @if ($highlights->hasPages() && $highlights->isNotEmpty())
                    <span class="inline-flex items-center self-start sm:self-center rounded-full border border-navy-900/10 bg-white/75 px-3 py-1 text-[12px] font-medium text-navy-900 tabular-nums whitespace-nowrap">
                        Hal. {{ $highlights->currentPage() }} / {{ $highlights->lastPage() }}
                    </span>
                @endif
            </div>

            @if ($highlights->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6">Postingan &amp; Cuplikan Caption</th>
                                <th scope="col" class="px-3">Tipe</th>
                                <th scope="col" class="px-3">Tanggal Posting</th>
                                <th scope="col" class="px-3 text-center">Urutan</th>
                                <th scope="col" class="px-3">Status &amp; Izin</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[14px]">
                            @foreach ($highlights as $item)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 min-w-[300px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.instagram.edit', $item) }}"
                                                class="shrink-0 block w-14 aspect-instagram rounded-[10px] overflow-hidden border border-navy-900/10 bg-slate-100"
                                                tabindex="-1"
                                                aria-hidden="true"
                                            >
                                                @if ($item->thumbnail_url)
                                                    <img
                                                        src="{{ $item->thumbnail_url }}"
                                                        alt=""
                                                        loading="lazy"
                                                        class="h-full w-full object-cover"
                                                    >
                                                @else
                                                    <span class="h-full w-full flex items-center justify-center text-slate-400">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                                                            <circle cx="12" cy="12" r="4"/>
                                                        </svg>
                                                    </span>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-1">
                                                <a
                                                    href="{{ route('admin.instagram.edit', $item) }}"
                                                    class="block text-[14px] font-semibold text-navy-950 hover:text-navy-700 leading-snug line-clamp-2 transition-colors"
                                                >
                                                    {{ $item->caption ? Str::limit($item->caption, 120) : 'Tanpa caption ringkas' }}
                                                </a>

                                                <a
                                                    href="{{ $item->post_url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 text-[12px] text-slate-500 hover:text-navy-900 max-w-[280px] truncate transition-colors"
                                                    title="{{ $item->post_url }}"
                                                >
                                                    <span class="truncate">{{ preg_replace('#^https?://(?:www\.)?#i', '', $item->post_url) }}</span>
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5M10 14L19 5M19 13v5a1 1 0 01-1 1H6a1 1 0 01-1-1V6a1 1 0 011-1h5"/>
                                                    </svg>
                                                </a>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <x-status-badge :status="$item->post_type" size="sm" />
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-[13.5px] text-slate-600 tabular-nums">
                                        {{ $item->formatted_posted_at ?? '-' }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-center">
                                        <span class="admin-glass-squircle">
                                            {{ $item->sort_order }}
                                        </span>
                                    </td>

                                    <td class="px-3">
                                        <x-status-badge
                                            :status="$item->status"
                                            :cleared="$item->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </td>

                                    <td class="pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a
                                                href="{{ route('admin.instagram.edit', $item) }}"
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
                                                    name: 'delete-instagram',
                                                    action: @js(route('admin.instagram.destroy', $item)),
                                                    method: 'DELETE',
                                                    title: 'Hapus Highlight Instagram?',
                                                    message: @js('Highlight Instagram ini beserta file thumbnail WebP lokalnya akan dihapus secara permanen dari penyimpanan.'),
                                                    confirmText: 'Ya, Hapus Highlight',
                                                })"
                                                aria-label="Hapus highlight Instagram urutan {{ $item->sort_order }}"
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

                @if ($highlights->hasPages())
                    <div class="px-5 py-4 sm:px-6 border-t border-navy-900/[0.07] bg-white/30">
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
                            icon="search"
                            title="Halaman tidak ditemukan"
                            :description="'Halaman ' . $highlights->currentPage() . ' melebihi total halaman yang tersedia (' . $highlights->lastPage() . ' halaman untuk ' . $highlights->total() . ' highlight).'"
                        >
                            <x-button variant="primary" size="sm" :href="$highlights->url($highlights->lastPage())">
                                Kembali ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($hasActiveFilters)
                        <x-empty-state
                            icon="search"
                            title="Highlight Instagram tidak ditemukan"
                            description="Tidak ada postingan terkurasi yang cocok dengan kata kunci atau filter yang dipilih."
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.instagram.index')">
                                Reset Semua Filter
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            icon="instagram"
                            title="Belum ada highlight Instagram"
                            description="Tambahkan postingan pilihan dari @lapasperempuansemarang lengkap dengan thumbnail lokal WebP agar tampilan feed selalu rapi."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.instagram.create')">
                                + Tambah Highlight Pertama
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
