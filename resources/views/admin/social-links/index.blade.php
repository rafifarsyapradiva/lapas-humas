@extends('layouts.admin')

@section('page_title', 'Media Sosial')
@section('page_subtitle', 'Kelola tautan kanal resmi yang tampil di Header dan Footer portal publik.')

@section('header_actions')
    <x-button variant="primary" size="sm" :href="route('admin.social-links.create')">
        Tambah Media Sosial
    </x-button>
@endsection

@section('content')
    @php
        $hasActiveFilters = $search !== '' || $status !== '' || $perPage !== $defaultPerPage;
    @endphp

    <div class="space-y-5">
        {{-- Inline Flash Notifications --}}
        @if (is_string(session('success')) && trim((string) session('success')) !== '')
            <x-alert type="success" :dismissible="true" class="rounded-[14px]">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (is_string(session('warning')) && trim((string) session('warning')) !== '')
            <x-alert type="warning" title="Perhatian" :dismissible="true" class="rounded-[14px]">
                {{ session('warning') }}
            </x-alert>
        @endif

        @if (is_string(session('error')) && trim((string) session('error')) !== '')
            <x-alert type="error" :dismissible="true" class="rounded-[14px]">
                {{ session('error') }}
            </x-alert>
        @endif

        {{-- Daftar Media Sosial + Pencarian & Filter --}}
        <section aria-labelledby="heading-social-links-list" class="admin-card overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-navy-900/[0.06] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <h2 id="heading-social-links-list" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                        Daftar Kanal Media Sosial
                    </h2>
                    <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 tabular-nums">
                        {{ number_format($socialLinks->total(), 0, ',', '.') }}
                    </span>
                </div>

                <form method="GET" action="{{ route('admin.social-links.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                    <div class="relative sm:w-56">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input
                            id="social-link-search"
                            name="search"
                            type="search"
                            value="{{ $search }}"
                            aria-label="Cari tautan media sosial"
                            placeholder="Cari platform, label, handle..."
                            class="editorial-field !rounded-full min-h-[38px] pl-9 pr-4 py-1.5 text-[13.5px] placeholder:text-slate-400"
                        >
                    </div>

                    <select
                        id="social-link-status"
                        name="status"
                        aria-label="Filter status aktif"
                        class="editorial-field !rounded-full sm:w-[140px] min-h-[38px] px-3.5 py-1.5 pr-8 text-[13.5px]"
                    >
                        <option value="" @selected($status === '')>Semua Status</option>
                        <option value="active" @selected($status === 'active')>Aktif</option>
                        <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    </select>

                    <select
                        id="social-link-per-page"
                        name="per_page"
                        aria-label="Jumlah baris per halaman"
                        class="editorial-field !rounded-full sm:w-[122px] min-h-[38px] px-3.5 py-1.5 pr-8 text-[13.5px] tabular-nums"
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
                            <x-button variant="ghost" size="sm" :href="route('admin.social-links.index')" class="min-h-[38px]">
                                Reset
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>

            @if ($socialLinks->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col" class="pl-5 pr-3 sm:pl-6 w-20 text-center">Urutan</th>
                                <th scope="col" class="px-3 w-40">Platform</th>
                                <th scope="col" class="px-3">Label &amp; Handle</th>
                                <th scope="col" class="px-3">Tautan URL</th>
                                <th scope="col" class="px-3 w-44">Status</th>
                                <th scope="col" class="pl-3 pr-5 sm:pr-6 text-right w-40">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13.5px]">
                            @foreach ($socialLinks as $socialLink)
                                @php
                                    $safeUrl = $socialLink->safe_url;
                                    $isThreadsPendingUrl = strtolower((string) $socialLink->platform) === 'threads' && $safeUrl === null;
                                @endphp
                                <tr>
                                    <td class="pl-5 pr-3 sm:pl-6 text-center text-slate-500 tabular-nums">
                                        {{ $socialLink->sort_order }}
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2.5">
                                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-navy-900/[0.06] text-navy-900 ring-1 ring-inset ring-navy-900/10">
                                                <x-social-icon :platform="$socialLink->platform" class="h-4 w-4" />
                                            </span>
                                            <span class="font-medium text-navy-950">
                                                {{ $socialLink->platform_name }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="px-3 min-w-[190px]">
                                        <a
                                            href="{{ route('admin.social-links.edit', $socialLink) }}"
                                            class="font-medium text-navy-950 hover:text-navy-700 leading-snug transition-colors"
                                        >
                                            {{ $socialLink->label }}
                                        </a>
                                        @if (is_string($socialLink->handle) && trim($socialLink->handle) !== '')
                                            <p class="mt-0.5 text-[12.5px] text-slate-500 truncate max-w-[240px]">
                                                {{ $socialLink->handle }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-3 min-w-[240px] max-w-[340px]">
                                        @if ($safeUrl !== null)
                                            <a
                                                href="{{ $safeUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1.5 text-[13px] text-navy-700 hover:text-navy-950 hover:underline underline-offset-2 break-all"
                                            >
                                                <span class="line-clamp-1">{{ $safeUrl }}</span>
                                                <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5M10 14L19 5M19 13v5a1 1 0 01-1 1H6a1 1 0 01-1-1V6a1 1 0 011-1h5"/>
                                                </svg>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 border border-amber-200/80 px-2.5 py-1 text-[12px] font-medium text-amber-900">
                                                <svg class="h-3.5 w-3.5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="9"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/>
                                                </svg>
                                                <span>
                                                    {{ $isThreadsPendingUrl ? 'URL Threads belum diverifikasi admin' : 'URL belum diisi (wajib diisi sebelum aktif)' }}
                                                </span>
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-3 whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            @if ($socialLink->is_active && $safeUrl !== null)
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50/85 px-2.5 py-0.5 text-[12px] font-medium text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                                    <span>Aktif</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-[12px] font-medium text-slate-700 ring-1 ring-inset ring-slate-500/20">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                                                    <span>Nonaktif</span>
                                                </span>
                                            @endif

                                            <form method="POST" action="{{ route('admin.social-links.toggle', $socialLink) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="text-[12px] font-medium text-navy-700 hover:text-navy-950 underline underline-offset-2 cursor-pointer"
                                                >
                                                    {{ $socialLink->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>

                                    <td class="pl-3 pr-5 sm:pr-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('admin.social-links.edit', $socialLink) }}"
                                                class="admin-action-link"
                                            >
                                                Edit
                                            </a>

                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    name: 'delete-social-link',
                                                    action: @js(route('admin.social-links.destroy', $socialLink)),
                                                    method: 'DELETE',
                                                    title: 'Hapus Media Sosial?',
                                                    message: @js('Tautan media sosial "' . $socialLink->label . '" akan dihapus secara permanen dari portal publik.'),
                                                    confirmText: 'Hapus',
                                                })"
                                                aria-label="Hapus media sosial {{ $socialLink->label }}"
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

                @if ($socialLinks->hasPages())
                    <div class="px-5 py-3.5 sm:px-6 border-t border-navy-900/[0.06]">
                        {{ $socialLinks->links('components.editorial-pagination', [
                            'itemLabel' => 'media sosial',
                            'ariaLabel' => 'Navigasi halaman daftar media sosial admin',
                            'compact' => true,
                        ]) }}
                    </div>
                @endif
            @else
                <div class="p-6">
                    @if ($socialLinks->total() > 0 && $socialLinks->currentPage() > $socialLinks->lastPage())
                        <x-empty-state
                            title="Halaman tidak ditemukan"
                            :description="'Total tersedia ' . $socialLinks->lastPage() . ' halaman.'"
                        >
                            <x-button variant="primary" size="sm" :href="$socialLinks->url($socialLinks->lastPage())">
                                Ke Halaman Terakhir
                            </x-button>
                        </x-empty-state>
                    @elseif ($search !== '' || $status !== '')
                        <x-empty-state
                            title="Media sosial tidak ditemukan"
                            description="Tidak ada tautan yang cocok dengan kata kunci atau filter status."
                        >
                            <x-button variant="secondary" size="sm" :href="route('admin.social-links.index')">
                                Reset Filter
                            </x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            title="Belum ada tautan media sosial"
                            description="Tambahkan kanal resmi media sosial agar tampil di Header dan Footer portal."
                        >
                            <x-button variant="primary" size="sm" :href="route('admin.social-links.create')">
                                Tambah Media Sosial
                            </x-button>
                        </x-empty-state>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection

@push('modals')
    <x-confirm-modal name="delete-social-link" />
@endpush
