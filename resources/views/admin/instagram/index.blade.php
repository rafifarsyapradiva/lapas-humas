@extends('layouts.admin')

@section('page_title', 'Highlight Instagram')
@section('page_subtitle', 'Kurasi unggahan pilihan dan thumbnail lokal dari akun resmi Instagram.')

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
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
        </svg>
        <span>Tambah Highlight</span>
    </x-button>
@endsection

@section('content')
    @php
        use Illuminate\Support\Str;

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
                            class="editorial-field sm:w-[160px] min-h-[38px] px-3 py-1.5 pr-8 text-[13.5px]"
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
                                                class="admin-thumb shrink-0 flex items-center justify-center w-12 aspect-instagram"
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
                                                    <svg class="h-4.5 w-4.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                                                        <circle cx="12" cy="12" r="4"/>
                                                    </svg>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1 space-y-0.5">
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
                                                    class="block text-[12px] text-slate-500 hover:text-navy-900 max-w-[340px] truncate transition-colors"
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
