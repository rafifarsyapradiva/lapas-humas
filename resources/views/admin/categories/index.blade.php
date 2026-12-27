@extends('layouts.admin')

@section('page_title', 'Kategori Kegiatan')

@section('header_actions')
    <x-button variant="primary" size="sm" :href="route('admin.categories.create')">
        Tambah Kategori
    </x-button>
@endsection

@section('content')
    @php
        $hasActiveFilters = $search !== '' || $perPage !== $defaultPerPage;
    @endphp

    <div
        x-data="{
            blockedModal: {
                open: false,
                name: '',
                albumsCount: 0,
                albumsUrl: '',
            },
            openBlockedModal(payload) {
                this.blockedModal.name = payload.name || '';
                this.blockedModal.albumsCount = Number(payload.albumsCount || 0);
                this.blockedModal.albumsUrl = payload.albumsUrl || '';
                this.blockedModal.open = true;
                this.$nextTick(() => this.$refs.blockedCloseButton?.focus());
            },
            closeBlockedModal() {
                this.blockedModal.open = false;
            },
        }"
        @keydown.escape.window="if (blockedModal.open) closeBlockedModal()"
        class="space-y-5"
    >
        {{-- Inline Flash Notifications --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true" class="rounded-[14px]">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('warning')) && trim((string) session('warning')) !== '')
            <x-alert type="warning" title="Penghapusan Kategori Dibatalkan" :dismissible="true" class="rounded-[14px]">
                {{ session('warning') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true" class="rounded-[14px]">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Daftar Kategori + Pencarian --}}
        <section aria-labelledby="heading-category-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.06] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <h2 id="heading-category-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Daftar Kategori
                    </h2>
                    <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 tabular-nums">
                        {{ number_format($categories->total(), 0, ',', '.') }}
                    </span>
                </div>

                <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                    <div class="relative sm:w-64">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="category-search"
                            name="search"
                            type="search"
                            value="{{ $search }}"
                            aria-label="Cari kategori"
                            placeholder="Cari nama atau slug..."
                            class="editorial-field !rounded-full min-h-[38px] pl-9 pr-4 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <select
                        id="category-per-page"
                        name="per_page"
                        aria-label="Jumlah baris per halaman"
                        class="editorial-field !rounded-full sm:w-[126px] min-h-[38px] px-3.5 py-1.5 pr-8 text-[13.5px] tabular-nums"
                    >
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>
                                {{ $option }} baris
                            </option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-2">
                        <x-button type="submit" variant="secondary" size="sm" class="min-h-[38px]">
                            Terapkan
                        </x-button>

                        @if ($hasActiveFilters)
                            <x-button variant="ghost" size="sm" :href="route('admin.categories.index')" class="min-h-[38px]">
                                Reset
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>

            @if ($categories->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6 w-20 text-center">Urutan</th>
                                <th scope="col" class="px-3">Nama</th>
                                <th scope="col" class="px-3">Slug</th>
                                <th scope="col" class="px-3 w-36">Konten</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right w-36">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($categories as $category)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 text-center text-slate-500 tabular-nums">
                                        {{ $category->sort_order }}
                                    </td>

                                    <td class="px-3 min-w-[240px]">
                                        <a
                                            href="{{ route('admin.categories.edit', $category) }}"
                                            class="font-medium text-navy-950 hover:text-navy-700 leading-snug transition-colors"
                                        >
                                            {{ $category->name }}
                                        </a>
                                        @if (is_string($category->description) && trim($category->description) !== '')
                                            <p class="mt-0.5 text-[12.5px] text-slate-500 line-clamp-1 max-w-[440px]">
                                                {{ $category->description }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-[13px] text-slate-500">
                                        {{ $category->slug }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap tabular-nums">
                                        @if ($category->albums_count > 0 || ($category->videos_count ?? 0) > 0)
                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[13px]">
                                                @if ($category->albums_count > 0)
                                                    <a
                                                        href="{{ route('admin.albums.index', ['category_id' => $category->id]) }}"
                                                        class="font-medium text-navy-800 hover:text-navy-950 hover:underline underline-offset-2"
                                                    >
                                                        {{ $category->albums_count }} album
                                                    </a>
                                                @endif
                                                @if (($category->videos_count ?? 0) > 0)
                                                    <a
                                                        href="{{ route('admin.videos.index', ['category_label' => $category->name]) }}"
                                                        class="font-medium text-teal-dark hover:text-navy-950 hover:underline underline-offset-2"
                                                    >
                                                        {{ $category->videos_count }} video
                                                    </a>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-slate-400">0</span>
                                        @endif
                                    </td>

                                    <td class="pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('admin.categories.edit', $category) }}"
                                                class="admin-action-link"
                                            >
                                                Edit
                                            </a>

                                            @if ($category->albums_count > 0)
                                                <button
                                                    type="button"
                                                    @click="openBlockedModal({
                                                        name: @js($category->name),
                                                        albumsCount: {{ (int) $category->albums_count }},
                                                        albumsUrl: @js(route('admin.albums.index', ['category_id' => $category->id])),
                                                    })"
                                                    aria-label="Hapus kategori {{ $category->name }} (sedang dipakai {{ $category->albums_count }} album)"
                                                    class="admin-action-link-muted"
                                                >
                                                    Hapus
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="$dispatch('open-confirm-modal', {
                                                        name: 'delete-category',
                                                        action: @js(route('admin.categories.destroy', $category)),
                                                        method: 'DELETE',
                                                        title: 'Hapus Kategori?',
                                                        message: @js('Kategori "' . $category->name . '" akan dihapus secara permanen.'),
                                                        confirmText: 'Hapus',
                                                    })"
                                                    aria-label="Hapus kategori {{ $category->name }}"
                                                    class="admin-action-link-danger"
                                                >
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($categories->hasPages())
                    <div class="px-5 py-3.5 sm:px-6 border-t border-navy-900/[0.06]">
                        {{ $categories->links('components.editorial-pagination', [
                            'itemLabel' => 'kategori',
                            'ariaLabel' => 'Navigasi halaman daftar kategori admin',
                            'compact' => true,
                        ]) }}
                    </div>
                @endif
            @else
                <div class="p-6">
                    @if ($categories->total() > 0 && $categories->currentPage() > $categories->lastPage())
                        <x-empty-state
                            title="Halaman tidak ditemukan"
                            :description="'Total tersedia ' . $categories->lastPage() . ' halaman.'"
                        >
                            <x-button variant="primary" size="sm" :href="$categories->url($categories->lastPage())">
                                Ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($search !== '')
                        <x-empty-state
                            title="Kategori tidak ditemukan"
                            :description="'Tidak ada hasil untuk &quot;' . $search . '&quot;.'"
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.categories.index')">
                                Reset Pencarian
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            title="Belum ada kategori"
                            description="Tambahkan kategori untuk mengelompokkan album dokumentasi."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.categories.create')">
                                Tambah Kategori
                            </x-button>
                        </x-empty-state>
                    @endif
                </div>
            @endif
        </section>

        {{-- Modal Peringatan Kategori Terpakai --}}
        <div
            x-show="blockedModal.open"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-120"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click.self="closeBlockedModal()"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/38 backdrop-blur-md"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="blocked-category-title"
                aria-describedby="blocked-category-desc"
                class="admin-modal-panel w-full max-w-md p-6"
            >
                <div class="space-y-1.5">
                    <h3 id="blocked-category-title" class="text-[17px] font-semibold text-navy-950 leading-snug tracking-tight">
                        Kategori Masih Digunakan
                    </h3>
                    <p id="blocked-category-desc" class="text-[13.5px] text-slate-600 leading-relaxed">
                        <strong class="text-navy-950" x-text="blockedModal.name"></strong> masih dipakai oleh
                        <strong class="text-navy-950" x-text="blockedModal.albumsCount"></strong> album.
                        Pindahkan album terkait ke kategori lain sebelum menghapusnya.
                    </p>
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button
                        x-ref="blockedCloseButton"
                        type="button"
                        @click="closeBlockedModal()"
                        class="admin-glass-pill-btn btn-editorial inline-flex items-center justify-center min-h-[40px] px-4.5 text-navy-900 text-[14px] font-medium cursor-pointer"
                    >
                        Tutup
                    </button>

                    <a
                        :href="blockedModal.albumsUrl"
                        class="admin-btn-primary btn-editorial inline-flex items-center justify-center min-h-[40px] px-4.5 text-[14px] font-medium"
                    >
                        Lihat Album
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    <x-confirm-modal name="delete-category" />
@endpush
