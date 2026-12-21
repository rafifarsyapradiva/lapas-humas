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
        Lihat Publik
    </x-button>

    <x-button variant="primary" size="sm" :href="route('admin.instagram.create')">
        Tambah Highlight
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

        {{-- Daftar Highlight + Filter --}}
        <section aria-labelledby="heading-instagram-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.06] flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="heading-instagram-list" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                        Daftar Highlight
                        <span class="ml-1.5 font-normal text-slate-500 tabular-nums">{{ number_format($highlights->total(), 0, ',', '.') }}</span>
                    </h2>
                </div>

                <form method="GET" action="{{ route('admin.instagram.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                    <div class="sm:col-span-2 lg:col-span-4">
                        <input
                            id="instagram-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            aria-label="Cari postingan Instagram"
                            placeholder="Cari caption atau URL..."
                            class="editorial-field min-h-[38px] px-3 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            id="instagram-type-filter"
                            name="post_type"
                            aria-label="Filter tipe konten"
                            class="editorial-field min-h-[38px] px-3 py-1.5 pr-8 text-[13.5px]"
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

                    <div class="lg:col-span-2">
                        <select
                            id="instagram-status-filter"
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
                            id="instagram-per-page"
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
                            <x-button variant="ghost" size="sm" :href="route('admin.instagram.index')" class="min-h-[38px]">
                                Reset
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>

            @if ($highlights->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6 w-14 text-center">No</th>
                                <th scope="col" class="px-3">Postingan</th>
                                <th scope="col" class="px-3">Tipe</th>
                                <th scope="col" class="px-3">Tanggal</th>
                                <th scope="col" class="px-3">Status</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($highlights as $item)
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 text-center text-slate-500 tabular-nums">
                                        {{ $item->sort_order }}
                                    </td>

                                    <td class="px-3 min-w-[300px]">
                                        <div class="flex items-center gap-3.5">
                                            <a
                                                href="{{ route('admin.instagram.edit', $item) }}"
                                                class="shrink-0 block w-12 aspect-instagram rounded-lg overflow-hidden bg-slate-200/70"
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
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-0.5">
                                                <a
                                                    href="{{ route('admin.instagram.edit', $item) }}"
                                                    class="block font-medium text-navy-950 hover:text-navy-700 leading-snug line-clamp-2 transition-colors"
                                                >
                                                    {{ $item->caption ? Str::limit($item->caption, 110) : 'Tanpa caption' }}
                                                </a>

                                                <a
                                                    href="{{ $item->post_url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="block text-[12px] text-slate-500 hover:text-navy-900 max-w-[280px] truncate transition-colors"
                                                    title="{{ $item->post_url }}"
                                                >
                                                    {{ preg_replace('#^https?://(?:www\.)?#i', '', $item->post_url) }}
                                                </a>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <x-status-badge :status="$item->post_type" size="sm" />
                                    </td>

                                    <td class="px-3 whitespace-nowrap text-slate-600 tabular-nums">
                                        {{ $item->formatted_posted_at ?? '-' }}
                                    </td>

                                    <td class="px-3">
                                        <x-status-badge
                                            :status="$item->status"
                                            :cleared="$item->is_cleared_for_public"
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
                            description="Tambahkan postingan pilihan dari @lapasperempuansemarang."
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
