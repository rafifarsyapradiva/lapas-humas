@extends('layouts.admin')

@section('page_title', 'Kategori Kegiatan')

@section('header_actions')
    <x-button variant="primary" size="sm" :href="route('admin.categories.create')">
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
        </svg>
        <span>Tambah Kategori</span>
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
        {{-- Ringkasan Singkat Halaman --}}
        <section class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-[13.5px] text-slate-600 leading-relaxed">
                Kelola daftar kategori yang menjadi tab filter galeri dokumentasi pada halaman publik.
            </p>
            <span class="admin-glass-capsule self-start sm:self-center tabular-nums">
                <span class="h-1.5 w-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                <span>{{ number_format($categories->total(), 0, ',', '.') }} kategori terdaftar</span>
            </span>
        </section>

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

        {{-- Panel Pencarian & Filter --}}
        <section aria-label="Pencarian kategori" class="admin-card p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
                <div class="flex-1 min-w-0">
                    <label for="category-search" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Cari Kategori
                    </label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="category-search"
                            name="search"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Nama kategori, slug, atau deskripsi..."
                            class="editorial-field pl-10 pr-3.5 py-2.5 text-[14px] placeholder:text-slate-400"
                        >
                    </div>
                </div>

                <div class="sm:w-40 shrink-0">
                    <label for="category-per-page" class="block text-[12px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Tampilkan
                    </label>
                    <select
                        id="category-per-page"
                        name="per_page"
                        class="editorial-field px-3.5 py-2.5 pr-10 text-[14px] tabular-nums"
                    >
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>
                                {{ $option }} baris
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-button type="submit" variant="primary" size="md">
                        Terapkan
                    </x-button>

                    @if ($hasActiveFilters)
                        <x-button variant="secondary" size="md" :href="route('admin.categories.index')">
                            Reset
                        </x-button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Tabel Daftar Kategori --}}
        <section aria-labelledby="heading-category-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.07] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="heading-category-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Daftar Kategori Kegiatan
                    </h2>
                    <p class="mt-0.5 text-[12.5px] text-slate-500">
                        @if ($categories->isNotEmpty())
                            Menampilkan {{ $categories->firstItem() }}–{{ $categories->lastItem() }} dari {{ $categories->total() }} kategori, diurutkan berdasarkan urutan tampil.
                        @elseif ($categories->total() > 0 && $categories->currentPage() > $categories->lastPage())
                            Halaman {{ $categories->currentPage() }} melebihi batas halaman (total {{ $categories->lastPage() }} halaman, {{ $categories->total() }} kategori).
                        @else
                            Belum ada kategori yang cocok dengan kriteria pencarian saat ini.
                        @endif
                    </p>
                </div>
                @if ($categories->hasPages() && $categories->isNotEmpty())
                    <span class="inline-flex items-center self-start sm:self-center rounded-full border border-navy-900/10 bg-white/75 px-3 py-1 text-[12px] font-medium text-navy-900 tabular-nums whitespace-nowrap">
                        Hal. {{ $categories->currentPage() }} / {{ $categories->lastPage() }}
                    </span>
                @endif
            </div>

            @if ($categories->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6 w-20 text-center">Urutan</th>
                                <th scope="col" class="px-3">Nama Kategori</th>
                                <th scope="col" class="px-3">Slug URL</th>
                                <th scope="col" class="px-3 w-36">Album Terkait</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right w-44">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[14px]">
                            @foreach ($categories as $category)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 text-center">
                                        <span class="admin-glass-squircle">
                                            {{ $category->sort_order }}
                                        </span>
                                    </td>

                                    <td class="px-3 min-w-[230px]">
                                        <a
                                            href="{{ route('admin.categories.edit', $category) }}"
                                            class="block text-[14.5px] font-semibold text-navy-950 hover:text-navy-700 leading-snug transition-colors"
                                        >
                                            {{ $category->name }}
                                        </a>
                                        @if (is_string($category->description) && trim($category->description) !== '')
                                            <p class="mt-0.5 text-[12.5px] text-slate-500 leading-relaxed line-clamp-1 max-w-[420px]">
                                                {{ $category->description }}
                                            </p>
                                        @else
                                            <p class="mt-0.5 text-[12px] text-slate-400 italic">
                                                Belum ada deskripsi
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <code class="admin-glass-chip tracking-tight">
                                            {{ $category->slug }}
                                        </code>
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        @if ($category->albums_count > 0)
                                            <a
                                                href="{{ route('admin.albums.index', ['category_id' => $category->id]) }}"
                                                class="inline-flex items-center gap-1.5 rounded-full border border-teal-border bg-teal-soft px-2.5 py-1 text-[12.5px] font-medium text-teal-dark hover:bg-[#e1f1f2] transition-colors duration-150 tabular-nums"
                                                title="Lihat album dalam kategori {{ $category->name }}"
                                            >
                                                <span>{{ $category->albums_count }} album</span>
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/>
                                                </svg>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-navy-900/[0.07] bg-navy-900/[0.03] px-2.5 py-1 text-[12.5px] text-slate-500 tabular-nums">
                                                0 album
                                            </span>
                                        @endif
                                    </td>

                                    <td class="pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a
                                                href="{{ route('admin.categories.edit', $category) }}"
                                                class="admin-action-btn"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                                </svg>
                                                <span>Edit</span>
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
                                                    class="admin-action-locked"
                                                >
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                        <rect x="5" y="11" width="14" height="10" rx="2"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 018 0v4"/>
                                                    </svg>
                                                    <span>Hapus</span>
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="$dispatch('open-confirm-modal', {
                                                        name: 'delete-category',
                                                        action: @js(route('admin.categories.destroy', $category)),
                                                        method: 'DELETE',
                                                        title: 'Hapus Kategori Kegiatan?',
                                                        message: @js('Kategori "' . $category->name . '" akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.'),
                                                        confirmText: 'Ya, Hapus Kategori',
                                                    })"
                                                    aria-label="Hapus kategori {{ $category->name }}"
                                                    class="admin-action-danger"
                                                >
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/>
                                                    </svg>
                                                    <span>Hapus</span>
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
                    <div class="px-5 py-4 sm:px-6 border-t border-navy-900/[0.07] bg-white/30">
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
                            icon="search"
                            title="Halaman tidak ditemukan"
                            :description="'Halaman ' . $categories->currentPage() . ' melebihi total halaman yang tersedia (' . $categories->lastPage() . ' halaman untuk ' . $categories->total() . ' kategori).'"
                        >
                            <x-button variant="primary" size="sm" :href="$categories->url($categories->lastPage())">
                                Kembali ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($search !== '')
                        <x-empty-state
                            icon="search"
                            title="Kategori tidak ditemukan"
                            :description="'Tidak ada kategori yang cocok dengan kata kunci &quot;' . $search . '&quot;.'"
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.categories.index')">
                                Tampilkan Semua Kategori
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            icon="folder"
                            title="Belum ada kategori kegiatan"
                            description="Tambahkan kategori seperti Pembinaan, Kunjungan, atau Hari Besar agar album dokumentasi dapat dikelompokkan rapi."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.categories.create')">
                                + Tambah Kategori Pertama
                            </x-button>
                        </x-empty-state>
                    @endif
                </div>
            @endif
        </section>

        {{-- Modal Peringatan Kategori Terpakai (Non-Destruktif) --}}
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
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-xs"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="blocked-category-title"
                aria-describedby="blocked-category-desc"
                class="admin-modal-panel w-full max-w-md p-6"
            >
                <div class="flex items-start gap-4">
                    <span class="shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-xl border border-amber-200/80 bg-amber-50 text-warning" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17.2A1.8 1.8 0 004.4 20h15.2a1.8 1.8 0 001.6-2.8L13.7 4.3a1.9 1.9 0 00-3.4 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.5v4m0 3h.01"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 id="blocked-category-title" class="text-[17px] font-semibold text-navy-950 leading-snug tracking-tight">
                            Kategori Masih Digunakan
                        </h3>
                        <p id="blocked-category-desc" class="mt-1.5 text-[13.5px] text-slate-600 leading-relaxed">
                            Kategori <strong class="text-navy-950" x-text="blockedModal.name"></strong> tidak dapat dihapus karena masih digunakan oleh
                            <strong class="text-navy-950" x-text="blockedModal.albumsCount"></strong> album dokumentasi.
                            Pindahkan seluruh album terkait ke kategori lain terlebih dahulu sebelum menghapus kategori ini.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button
                        x-ref="blockedCloseButton"
                        type="button"
                        @click="closeBlockedModal()"
                        class="btn-editorial inline-flex items-center justify-center min-h-[40px] px-4 rounded-[10px] border border-navy-900/12 bg-white text-navy-900 text-[14px] font-medium hover:bg-slate-50 cursor-pointer"
                    >
                        Mengerti
                    </button>

                    <a
                        :href="blockedModal.albumsUrl"
                        class="btn-editorial inline-flex items-center justify-center min-h-[40px] px-4 rounded-[10px] border border-navy bg-navy text-white text-[14px] font-medium hover:bg-navy-800"
                    >
                        Lihat Album Terkait
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    <x-confirm-modal name="delete-category" />
@endpush
