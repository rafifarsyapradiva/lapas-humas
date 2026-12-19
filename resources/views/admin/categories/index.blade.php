@extends('layouts.admin')

@section('page_title', 'Kategori Kegiatan')
@section('page_subtitle', 'Kelola daftar kategori yang mengendalikan tab filter galeri dokumentasi di halaman publik.')

@section('header_actions')
    <x-button variant="primary" size="sm" :href="route('admin.categories.create')">
        + Tambah Kategori
    </x-button>
@endsection

@section('content')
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
        class="space-y-6"
    >
        {{-- Inline Flash Notifications --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('warning')) && trim((string) session('warning')) !== '')
            <x-alert type="warning" title="Penghapusan Kategori Dibatalkan" :dismissible="true">
                {{ session('warning') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Panel Pencarian --}}
        <section aria-label="Pencarian kategori" class="rounded-lg border border-hairline bg-surface p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
                <div class="flex-1 min-w-0">
                    <label for="category-search" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Cari Kategori
                    </label>
                    <input
                        id="category-search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Cari berdasarkan nama kategori, slug, atau deskripsi..."
                        class="editorial-field px-3.5 py-2.5 text-[15px] placeholder:text-ink-muted/70"
                    >
                </div>

                <div class="sm:w-36 shrink-0">
                    <label for="category-per-page" class="block text-[13px] font-medium text-ink-muted mb-1.5">
                        Per Halaman
                    </label>
                    <select
                        id="category-per-page"
                        name="per_page"
                        class="editorial-field px-3.5 py-2.5 pr-10 text-[15px] tabular-nums"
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

                    @if ($search !== '' || $perPage !== $defaultPerPage)
                        <x-button variant="secondary" size="md" :href="route('admin.categories.index')">
                            Reset
                        </x-button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Kategori --}}
        <section aria-labelledby="heading-category-list" class="rounded-lg border border-hairline bg-surface overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-hairline flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="heading-category-list" class="font-editorial text-xl font-medium text-navy-900">
                        Daftar Kategori Kegiatan
                    </h2>
                    <p class="mt-0.5 text-[13px] text-ink-muted">
                        @if ($categories->isNotEmpty())
                            Menampilkan {{ $categories->firstItem() }}–{{ $categories->lastItem() }} dari {{ $categories->total() }} kategori (diurutkan berdasarkan urutan tampil).
                        @elseif ($categories->total() > 0 && $categories->currentPage() > $categories->lastPage())
                            Halaman {{ $categories->currentPage() }} melebihi batas halaman yang tersedia (total {{ $categories->lastPage() }} halaman, {{ $categories->total() }} kategori).
                        @else
                            Belum ada kategori yang cocok dengan kriteria tampilan saat ini.
                        @endif
                    </p>
                </div>
                @if ($categories->hasPages() && $categories->isNotEmpty())
                    <span class="inline-flex items-center self-start sm:self-center rounded-full border border-hairline bg-warm-paper px-3 py-1 text-[12px] font-medium text-navy-900 tabular-nums whitespace-nowrap">
                        Halaman {{ $categories->currentPage() }} dari {{ $categories->lastPage() }}
                    </span>
                @endif
            </div>

            @if ($categories->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline bg-warm-paper/80 text-[13px] font-medium text-ink-muted">
                                <th scope="col" class="py-3.5 pl-5 pr-3 sm:pl-6 w-20">Urutan</th>
                                <th scope="col" class="py-3.5 px-3">Nama Kategori</th>
                                <th scope="col" class="py-3.5 px-3">Slug</th>
                                <th scope="col" class="py-3.5 px-3 w-36">Album Terkait</th>
                                <th scope="col" class="py-3.5 pl-3 pr-5 sm:pr-6 text-right w-44">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline text-[14px]">
                            @foreach ($categories as $category)
                                <tr class="hover:bg-warm-paper/55 transition-colors duration-150">
                                    <td class="py-4 pl-5 pr-3 sm:pl-6 align-top">
                                        <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-hairline bg-warm-paper px-2 text-[13px] font-medium text-navy-900 tabular-nums">
                                            {{ $category->sort_order }}
                                        </span>
                                    </td>

                                    <td class="py-4 px-3 align-top min-w-[220px]">
                                        <p class="text-[15px] font-medium text-ink-900 leading-snug">
                                            {{ $category->name }}
                                        </p>
                                        @if (is_string($category->description) && trim($category->description) !== '')
                                            <p class="mt-1 text-[13px] text-ink-muted leading-relaxed line-clamp-2">
                                                {{ $category->description }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="py-4 px-3 align-top whitespace-nowrap">
                                        <code class="font-mono text-[13px] text-navy-800 bg-navy-50/75 border border-navy-100 rounded px-2 py-0.5">
                                            {{ $category->slug }}
                                        </code>
                                    </td>

                                    <td class="py-4 px-3 align-top whitespace-nowrap">
                                        @if ($category->albums_count > 0)
                                            <a
                                                href="{{ route('admin.albums.index', ['category_id' => $category->id]) }}"
                                                class="inline-flex items-center gap-1.5 rounded-full border border-navy-100 bg-navy-50 px-2.5 py-1 text-[13px] font-medium text-navy-900 hover:bg-navy-100 transition-colors duration-150 tabular-nums"
                                                title="Lihat album dalam kategori {{ $category->name }}"
                                            >
                                                <span>{{ $category->albums_count }} album</span>
                                                <span aria-hidden="true">&rarr;</span>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-hairline bg-warm-paper px-2.5 py-1 text-[13px] text-ink-muted tabular-nums">
                                                0 album
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-4 pl-3 pr-5 sm:pr-6 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <x-button
                                                variant="outline"
                                                size="sm"
                                                :href="route('admin.categories.edit', $category)"
                                            >
                                                Edit
                                            </x-button>

                                            @if ($category->albums_count > 0)
                                                <button
                                                    type="button"
                                                    @click="openBlockedModal({
                                                        name: @js($category->name),
                                                        albumsCount: {{ (int) $category->albums_count }},
                                                        albumsUrl: @js(route('admin.albums.index', ['category_id' => $category->id])),
                                                    })"
                                                    aria-label="Hapus kategori {{ $category->name }} (sedang dipakai {{ $category->albums_count }} album)"
                                                    class="btn-editorial inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-md border border-hairline bg-warm-paper text-[14px] font-medium text-ink-muted hover:text-warning hover:border-warning-border hover:bg-warning-soft transition-colors duration-150 cursor-pointer"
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
                                                        title: 'Hapus Kategori Kegiatan?',
                                                        message: @js('Kategori "' . $category->name . '" akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.'),
                                                        confirmText: 'Ya, Hapus Kategori',
                                                    })"
                                                    aria-label="Hapus kategori {{ $category->name }}"
                                                    class="btn-editorial inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-md border border-danger-border bg-danger-soft text-[14px] font-medium text-danger hover:bg-danger hover:text-white hover:border-danger transition-colors duration-150 cursor-pointer"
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
                    <div class="px-5 py-4 sm:px-6 border-t border-hairline bg-warm-paper/40">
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
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-950/60"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="blocked-category-title"
                aria-describedby="blocked-category-desc"
                class="w-full max-w-md rounded-lg border border-hairline bg-surface p-6 shadow-xl"
            >
                <div class="flex items-start gap-4">
                    <span class="shrink-0 inline-flex h-11 w-11 items-center justify-center rounded-full border border-warning-border bg-warning-soft text-warning" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17.2A1.8 1.8 0 004.4 20h15.2a1.8 1.8 0 001.6-2.8L13.7 4.3a1.9 1.9 0 00-3.4 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.5v4m0 3h.01"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 id="blocked-category-title" class="font-editorial text-xl font-medium text-navy-900 leading-snug">
                            Kategori Masih Digunakan
                        </h3>
                        <p id="blocked-category-desc" class="mt-2 text-[14px] text-ink-muted leading-relaxed">
                            Kategori <strong class="text-ink-900" x-text="blockedModal.name"></strong> tidak dapat dihapus karena masih digunakan oleh
                            <strong class="text-ink-900" x-text="blockedModal.albumsCount"></strong> album dokumentasi.
                            Pindahkan seluruh album terkait ke kategori lain terlebih dahulu sebelum menghapus kategori ini.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button
                        x-ref="blockedCloseButton"
                        type="button"
                        @click="closeBlockedModal()"
                        class="btn-editorial inline-flex items-center justify-center min-h-[44px] px-5 rounded-md border border-hairline bg-warm-stone text-ink-900 text-[15px] font-medium hover:bg-[#EAE6DD] cursor-pointer"
                    >
                        Mengerti
                    </button>

                    <a
                        :href="blockedModal.albumsUrl"
                        class="btn-editorial inline-flex items-center justify-center min-h-[44px] px-5 rounded-md border border-navy bg-navy text-white text-[15px] font-medium hover:bg-navy-800"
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
