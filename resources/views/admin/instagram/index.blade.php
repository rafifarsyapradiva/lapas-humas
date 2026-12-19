@extends('layouts.admin')

@section('page_title', 'Highlight Instagram')
@section('page_subtitle', 'Kurasi unggahan @lapasperempuansemarang dengan thumbnail lokal WebP agar grid publik selalu stabil.')

@section('header_actions')
    <x-button
        variant="outline"
        size="sm"
        :href="route('instagram.index')"
        target="_blank"
        rel="noopener noreferrer"
    >
        <span>Lihat Halaman Publik</span>
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
        </svg>
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.instagram.create')">
        + Tambah Highlight IG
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
        <section aria-label="Pencarian dan filter highlight Instagram" class="rounded-lg border border-hairline bg-surface p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.instagram.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label for="instagram-search" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Cari Postingan
                    </label>
                    <input
                        id="instagram-search"
                        name="search"
                        type="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Cuplikan caption atau URL postingan Instagram..."
                        class="editorial-field px-3.5 py-2.5 text-[15px] placeholder:text-ink-muted/70"
                    >
                </div>

                <div class="md:col-span-2">
                    <label for="instagram-type-filter" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Tipe Konten
                    </label>
                    <select
                        id="instagram-type-filter"
                        name="post_type"
                        class="editorial-field px-3.5 py-2.5 pr-10 text-[15px]"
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
                    <label for="instagram-status-filter" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Status
                    </label>
                    <select
                        id="instagram-status-filter"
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
                    <label for="instagram-per-page" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Per Halaman
                    </label>
                    <select
                        id="instagram-per-page"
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
                        <x-button variant="secondary" size="md" :href="route('admin.instagram.index')" title="Reset semua filter">
                            Reset
                        </x-button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Highlight Instagram --}}
        <section aria-labelledby="heading-instagram-list" class="rounded-lg border border-hairline bg-surface overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-hairline flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="heading-instagram-list" class="font-editorial text-xl font-medium text-navy-900">
                        Daftar Highlight Terkurasi
                    </h2>
                    <p class="mt-0.5 text-[13px] text-ink-muted">
                        @if ($highlights->isNotEmpty())
                            Menampilkan {{ $highlights->firstItem() }}–{{ $highlights->lastItem() }} dari {{ $highlights->total() }} highlight (diurutkan berdasarkan urutan tampil, lalu tanggal posting terbaru).
                        @elseif ($highlights->total() > 0 && $highlights->currentPage() > $highlights->lastPage())
                            Halaman {{ $highlights->currentPage() }} melebihi batas halaman yang tersedia (total {{ $highlights->lastPage() }} halaman, {{ $highlights->total() }} highlight).
                        @else
                            Belum ada highlight Instagram yang sesuai dengan filter saat ini.
                        @endif
                    </p>
                </div>
                @if ($highlights->hasPages() && $highlights->isNotEmpty())
                    <span class="inline-flex items-center self-start sm:self-center rounded-full border border-hairline bg-warm-paper px-3 py-1 text-[12px] font-medium text-navy-900 tabular-nums whitespace-nowrap">
                        Halaman {{ $highlights->currentPage() }} dari {{ $highlights->lastPage() }}
                    </span>
                @endif
            </div>

            @if ($highlights->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline bg-warm-paper/80 text-[13px] font-medium text-ink-muted">
                                <th scope="col" class="py-3.5 pl-5 pr-3 sm:pl-6">Postingan &amp; Cuplikan Caption</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Tipe</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Tanggal Posting</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Urutan</th>
                                <th scope="col" class="py-3.5 px-3 whitespace-nowrap">Status &amp; Izin</th>
                                <th scope="col" class="py-3.5 pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline text-[14px]">
                            @foreach ($highlights as $item)
                                <tr class="hover:bg-warm-paper/55 transition-colors duration-150">
                                    <td class="py-4 pl-5 pr-3 sm:pl-6 align-top min-w-[300px]">
                                        <div class="flex items-start gap-3.5">
                                            <a
                                                href="{{ route('admin.instagram.edit', $item) }}"
                                                class="shrink-0 block w-14 aspect-instagram rounded-md overflow-hidden border border-hairline bg-warm-stone"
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
                                                    <span class="h-full w-full flex items-center justify-center text-ink-muted/60">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                                                            <circle cx="12" cy="12" r="4"/>
                                                        </svg>
                                                    </span>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-1.5">
                                                <a
                                                    href="{{ route('admin.instagram.edit', $item) }}"
                                                    class="block text-[14px] font-medium text-navy-900 hover:text-navy-700 leading-snug line-clamp-2"
                                                >
                                                    {{ $item->caption ? Str::limit($item->caption, 120) : 'Tanpa caption ringkas' }}
                                                </a>

                                                <a
                                                    href="{{ $item->post_url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 font-mono text-[12px] text-ink-muted hover:text-navy-900 max-w-[280px] truncate"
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

                                    <td class="py-4 px-3 align-top whitespace-nowrap">
                                        <x-status-badge :status="$item->post_type" size="sm" />
                                    </td>

                                    <td class="py-4 px-3 align-top whitespace-nowrap text-ink-700">
                                        {{ $item->formatted_posted_at ?? '-' }}
                                    </td>

                                    <td class="py-4 px-3 align-top whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md border border-hairline bg-warm-paper px-2.5 py-0.5 text-[13px] font-medium text-ink-900 tabular-nums">
                                            #{{ $item->sort_order }}
                                        </span>
                                    </td>

                                    <td class="py-4 px-3 align-top">
                                        <x-status-badge
                                            :status="$item->status"
                                            :cleared="$item->is_cleared_for_public"
                                            size="sm"
                                        />
                                    </td>

                                    <td class="py-4 pl-3 pr-5 sm:pr-6 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <x-button
                                                variant="outline"
                                                size="sm"
                                                :href="route('admin.instagram.edit', $item)"
                                            >
                                                Edit
                                            </x-button>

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

                @if ($highlights->hasPages())
                    <div class="px-5 py-4 sm:px-6 border-t border-hairline bg-warm-paper/40">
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
