@extends('layouts.admin')

@section('page_title', 'Kelola Album & Foto')
@section('page_subtitle', $album->title)

@section('header_actions')
    <x-button variant="outline" size="sm" :href="route('admin.albums.index')">
        Kembali
    </x-button>

    <x-button variant="primary" size="sm" href="#kelola-foto">
        Unggah &amp; Kelola Foto
    </x-button>
@endsection

@section('content')
    @php
        $photoManagerPayload = [
            'albumId' => (int) $album->id,
            'albumTitle' => $album->title,
            'coverPhotoPath' => $album->cover_photo_path,
            'coverPhotoUrl' => $album->cover_url,
            'uploadUrl' => route('admin.albums.photos.store', $album),
            'reorderUrl' => route('admin.albums.photos.reorder', $album),
            'bulkDeleteUrl' => route('admin.albums.photos.bulk-destroy', $album),
            'maxUploadKb' => $maxUploadKb,
            'photos' => $initialPhotos,
        ];
    @endphp

    <div class="space-y-6">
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

        {{-- Ringkasan Album + Sampul Aktif (sinkron real-time dengan pengelola foto) --}}
        <section
            x-data="{
                coverUrl: @js($album->cover_url),
                photoCount: {{ count($initialPhotos) }},
            }"
            @album-meta-updated.window="coverUrl = $event.detail.coverUrl; photoCount = $event.detail.photoCount"
            aria-label="Ringkasan album dokumentasi"
            class="admin-card p-5 sm:p-6"
        >
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="flex items-start sm:items-center gap-4 min-w-0">
                    <div class="admin-thumb shrink-0 w-24 sm:w-28 aspect-editorial-card">
                        <template x-if="coverUrl">
                            <img
                                :src="coverUrl"
                                alt="Sampul album {{ $album->title }}"
                                class="h-full w-full object-cover"
                            >
                        </template>
                        <template x-if="!coverUrl">
                            <div class="h-full w-full flex flex-col items-center justify-center text-slate-400 p-2 text-center">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <circle cx="8.5" cy="10" r="1.5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                                </svg>
                                <span class="mt-1 text-[11px] leading-tight">Tanpa sampul</span>
                            </div>
                        </template>
                    </div>

                    <div class="min-w-0 space-y-1.5">
                        <h2 class="text-[18px] sm:text-[20px] font-semibold text-navy-950 tracking-tight leading-snug">
                            {{ $album->title }}
                        </h2>
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[13px] text-slate-600">
                            <span>{{ $album->category?->name ?? 'Tanpa Kategori' }}</span>
                            <span class="text-slate-300" aria-hidden="true">&middot;</span>
                            <span class="tabular-nums">{{ $album->formatted_event_date ?? '-' }}</span>
                            <span class="text-slate-300" aria-hidden="true">&middot;</span>
                            <span class="font-medium text-navy-950 tabular-nums"><span x-text="photoCount">{{ count($initialPhotos) }}</span> foto</span>
                        </div>
                        <div class="pt-0.5">
                            <x-status-badge
                                :status="$album->status"
                                :cleared="$album->is_cleared_for_public"
                                size="sm"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($album->is_publicly_visible ?? ($album->status->value === 'published' && $album->is_cleared_for_public))
                        <x-button
                            variant="outline"
                            size="sm"
                            :href="route('gallery.show', $album->slug)"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Lihat di Galeri
                        </x-button>
                    @endif

                    <button
                        type="button"
                        @click="$dispatch('open-confirm-modal', {
                            name: 'delete-album',
                            action: @js(route('admin.albums.destroy', $album)),
                            method: 'DELETE',
                            title: 'Hapus Album Ini?',
                            message: 'Album \u201C' + @js($album->title) + '\u201D beserta seluruh ' + photoCount + ' foto WebP di storage akan dihapus permanen dan tidak dapat dikembalikan.',
                            confirmText: 'Ya, Hapus Album',
                        })"
                        class="btn-editorial inline-flex items-center justify-center min-h-[36px] px-4 py-1.5 rounded-full border border-red-200/80 bg-red-50/70 backdrop-blur-md text-[13.5px] font-medium text-danger hover:bg-danger hover:text-white hover:border-danger transition-colors duration-150 cursor-pointer"
                    >
                        Hapus Album
                    </button>
                </div>
            </div>
        </section>

        {{-- Form Edit Informasi Album & Checklist Izin --}}
        @include('admin.albums._form', [
            'album' => $album,
            'action' => route('admin.albums.update', $album),
            'submitLabel' => 'Simpan Perubahan Album',
            'categories' => $categories,
        ])

        {{-- Bagian 3: Multi-Upload Drag & Drop & Manajemen Grid Foto --}}
        <section
            id="kelola-foto"
            x-data="editorialAlbumPhotoManager"
            @keydown.window="handleModalKeydown($event)"
            aria-labelledby="heading-kelola-foto"
            class="pt-6 border-t border-navy-900/[0.07] space-y-5"
        >
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                <div>
                    <h2 id="heading-kelola-foto" class="text-[16.5px] font-semibold text-navy-950 tracking-tight flex items-center gap-2">
                        <span>Galeri Foto</span>
                        <span class="inline-flex items-center rounded-full bg-navy-900/[0.06] px-2.5 py-0.5 text-[12px] font-semibold text-navy-900 tabular-nums" x-text="photos.length">{{ count($initialPhotos) }}</span>
                    </h2>
                    <p class="mt-0.5 text-[13px] text-slate-600">
                        Unggah banyak foto sekaligus. Otomatis dikonversi ke WebP tanpa metadata EXIF.
                    </p>
                </div>
            </div>

            {{-- Region ARIA Live untuk pembaca layar & umpan balik status --}}
            <div class="sr-only" aria-live="polite" aria-atomic="true" x-text="liveStatus"></div>

            {{-- Area Drag & Drop Multi-Upload Aksesibel --}}
            <div class="admin-card p-5 sm:p-6 space-y-5">
                <div
                    @dragenter="onDropzoneDragEnter($event)"
                    @dragover="onDropzoneDragOver($event)"
                    @dragleave="onDropzoneDragLeave($event)"
                    @drop="onDropzoneDrop($event)"
                    :class="isDraggingFiles
                        ? 'border-navy bg-navy-50/85 ring-2 ring-navy/20'
                        : 'border-navy-900/15 bg-white/50 hover:border-navy/45 hover:bg-white/75'"
                    class="rounded-[14px] border-2 border-dashed px-6 py-8 sm:py-10 text-center transition-colors duration-150"
                >
                    <input
                        x-ref="fileInput"
                        id="album-photos-input"
                        type="file"
                        name="photos[]"
                        multiple
                        accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.jpg,.jpeg,.png,.webp,.heic,.heif"
                        @change="onFileInputChange($event)"
                        :disabled="uploading"
                        class="sr-only"
                    >

                    <div class="mx-auto mb-3 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-navy-900/[0.06] text-navy-800">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4M4 16.5v1.5A2 2 0 006 20h12a2 2 0 002-2v-1.5"/>
                        </svg>
                    </div>

                    <p class="text-[15px] font-semibold text-navy-950">
                        <span x-show="!isDraggingFiles">Tarik &amp; lepas foto di sini</span>
                        <span x-show="isDraggingFiles" x-cloak>Lepaskan file untuk mengunggah</span>
                    </p>

                    <p class="mt-1 text-[13px] text-slate-500">
                        JPG, PNG, WebP, HEIC &middot; Maks. <span x-text="maxUploadMb + ' MB'">10 MB</span> per foto
                    </p>

                    <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                        <button
                            type="button"
                            @click="openFilePicker()"
                            :disabled="uploading"
                            class="ios-liquid-cta btn-editorial inline-flex items-center justify-center min-h-[40px] px-5 py-2 rounded-full text-white text-[14px] font-medium disabled:opacity-55 disabled:cursor-not-allowed cursor-pointer"
                        >
                            Pilih Foto dari Perangkat
                        </button>
                    </div>
                </div>

                {{-- Fallback Progressive Enhancement tanpa JavaScript --}}
                <noscript>
                    <form
                        method="POST"
                        action="{{ route('admin.albums.photos.store', $album) }}"
                        enctype="multipart/form-data"
                        class="rounded-md border border-hairline bg-warm-paper p-4 space-y-3"
                    >
                        @csrf
                        <label for="noscript-photos" class="block text-[14px] font-medium text-ink-900">
                            Unggah Foto (Mode Standar tanpa JavaScript)
                        </label>
                        <input
                            id="noscript-photos"
                            type="file"
                            name="photos[]"
                            multiple
                            required
                            accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.jpg,.jpeg,.png,.webp,.heic,.heif"
                            class="block w-full text-[14px]"
                        >
                        <x-button type="submit" variant="primary" size="sm">
                            Unggah Foto Sekarang
                        </x-button>
                    </form>
                </noscript>

                {{-- Progress Bar saat Upload Berlangsung --}}
                <div x-show="uploading || (uploadTotal > 0 && uploadCompleted > 0)" x-cloak class="space-y-2">
                    <div class="flex items-center justify-between gap-2 text-[13px]">
                        <span class="font-medium text-navy-900">
                            <template x-if="uploading">
                                <span>Mengunggah &amp; mengonversi ke WebP: <strong class="tabular-nums" x-text="uploadCompleted + ' / ' + uploadTotal"></strong> foto...</span>
                            </template>
                            <template x-if="!uploading">
                                <span>Selesai memproses <strong class="tabular-nums" x-text="uploadCompleted + ' / ' + uploadTotal"></strong> foto.</span>
                            </template>
                        </span>
                        <span class="font-mono text-[12px] text-ink-muted tabular-nums" x-text="uploadPercent + '%'"></span>
                    </div>

                    <div
                        role="progressbar"
                        aria-label="Progres unggah foto"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        :aria-valuenow="uploadPercent"
                        class="h-2.5 w-full overflow-hidden rounded-full bg-warm-stone border border-hairline"
                    >
                        <div
                            class="h-full bg-navy transition-[width] duration-200 ease-out"
                            :style="'width: ' + uploadPercent + '%'"
                        ></div>
                    </div>
                </div>

                {{-- Daftar Antrean File Terpilih --}}
                <div x-show="queue.length > 0" x-cloak class="space-y-3 pt-2 border-t border-navy-900/[0.07]">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-[14px] font-medium text-navy-900">
                            Antrean Unggah (<span class="tabular-nums" x-text="queue.length"></span> file)
                        </p>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                x-show="readyQueueCount > 0 || convertingQueueCount > 0"
                                type="button"
                                @click="startUpload(false)"
                                :disabled="uploading || convertingQueueCount > 0"
                                :aria-busy="(uploading || convertingQueueCount > 0).toString()"
                                class="btn-editorial inline-flex items-center justify-center min-h-[38px] px-4 py-1.5 rounded-[10px] border border-navy bg-navy text-white text-[13.5px] font-medium hover:bg-navy-800 disabled:opacity-55 disabled:cursor-not-allowed cursor-pointer"
                            >
                                <span x-show="!uploading && convertingQueueCount === 0" x-text="'Unggah ' + readyQueueCount + ' Foto'"></span>
                                <span x-show="!uploading && convertingQueueCount > 0" x-cloak x-text="'Menyiapkan HEIC (' + convertingQueueCount + ')...'"></span>
                                <span x-show="uploading" x-cloak>Mengunggah...</span>
                            </button>

                            <button
                                x-show="failedQueueCount > 0 && !uploading"
                                type="button"
                                @click="startUpload(true)"
                                class="btn-editorial inline-flex items-center justify-center min-h-[38px] px-4 py-1.5 rounded-[10px] border border-amber-300 bg-amber-50 text-amber-900 text-[13.5px] font-medium hover:bg-amber-100 cursor-pointer"
                            >
                                <span x-text="'Coba Ulang (' + failedQueueCount + ')'"></span>
                            </button>

                            <button
                                type="button"
                                @click="clearQueue()"
                                :disabled="uploading"
                                class="btn-editorial inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-[10px] border border-navy-900/12 bg-white text-navy-900 text-[13.5px] font-medium hover:bg-slate-50 disabled:opacity-55 cursor-pointer"
                            >
                                Bersihkan
                            </button>
                        </div>
                    </div>

                    <ul class="divide-y divide-navy-900/[0.06] rounded-[12px] border border-navy-900/[0.08] bg-white/75 max-h-[320px] overflow-y-auto">
                        <template x-for="item in queue" :key="item.uid">
                            <li class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="h-11 w-14 shrink-0 rounded overflow-hidden border border-hairline bg-warm-stone flex items-center justify-center">
                                        <template x-if="item.previewUrl">
                                            <img :src="item.previewUrl" alt="" class="h-full w-full object-cover">
                                        </template>
                                        <template x-if="!item.previewUrl && item.status === 'converting'">
                                            <svg class="h-4 w-4 text-navy-900 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9" class="opacity-25"/>
                                                <path stroke-linecap="round" d="M21 12a9 9 0 00-9-9"/>
                                            </svg>
                                        </template>
                                        <template x-if="!item.previewUrl && item.status !== 'converting'">
                                            <svg class="h-4 w-4 text-danger" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                                            </svg>
                                        </template>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-[14px] font-medium text-ink-900 truncate" x-text="item.name"></p>
                                        <p class="text-[12px] text-ink-muted tabular-nums" x-text="item.sizeLabel"></p>
                                        <p
                                            x-show="item.error"
                                            role="alert"
                                            class="mt-0.5 text-[12px] font-medium text-danger"
                                            x-text="item.error"
                                        ></p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <span
                                        x-show="item.status === 'converting'"
                                        class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-0.5 text-[12px] font-medium text-navy-900"
                                    >
                                        Konversi HEIC...
                                    </span>
                                    <span
                                        x-show="item.status === 'ready'"
                                        class="inline-flex items-center rounded-full border border-hairline bg-surface px-2.5 py-0.5 text-[12px] font-medium text-ink-700"
                                    >
                                        Siap
                                    </span>
                                    <span
                                        x-show="item.status === 'uploading'"
                                        class="inline-flex items-center rounded-full border border-navy-100 bg-navy-50 px-2.5 py-0.5 text-[12px] font-medium text-navy-900"
                                    >
                                        Mengonversi...
                                    </span>
                                    <span
                                        x-show="item.status === 'error' || item.status === 'invalid'"
                                        class="inline-flex items-center rounded-full border border-danger-border bg-danger-soft px-2.5 py-0.5 text-[12px] font-medium text-danger"
                                    >
                                        Gagal
                                    </span>

                                    <button
                                        type="button"
                                        @click="removeQueueItem(item.uid)"
                                        :disabled="uploading"
                                        :aria-label="'Hapus ' + item.name + ' dari antrean'"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-md text-ink-muted hover:text-danger hover:bg-danger-soft disabled:opacity-40 cursor-pointer"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                                        </svg>
                                    </button>
                                </div>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>

            {{-- Toolbar & Grid Pengelolaan Foto dalam Album --}}
            <div class="admin-card overflow-hidden">
                <div class="px-5 py-3.5 sm:px-6 border-b border-navy-900/[0.06] bg-navy-900/[0.02] flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <label
                            x-show="photos.length > 0"
                            class="inline-flex items-center gap-2 min-h-[36px] pr-2 text-[13.5px] font-medium text-navy-950 cursor-pointer select-none"
                        >
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                @change="toggleSelectAll()"
                                class="h-4.5 w-4.5 rounded border-slate-300 text-navy focus:ring-navy/30 cursor-pointer"
                            >
                            <span>Pilih Semua</span>
                        </label>

                        <span
                            x-show="hasSelection"
                            x-cloak
                            class="text-[13px] font-medium text-navy-900 tabular-nums"
                            x-text="selectedIds.length + ' foto terpilih'"
                        ></span>

                        <span
                            x-show="reordering"
                            x-cloak
                            class="inline-flex items-center gap-1.5 text-[13px] font-medium text-teal-dark"
                        >
                            Menyimpan urutan foto...
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <p x-show="photos.length > 1 && !hasSelection" class="text-[12.5px] text-slate-500">
                            Seret kartu foto atau gunakan tombol panah untuk mengatur urutan tampil.
                        </p>

                        <button
                            x-show="hasSelection"
                            x-cloak
                            type="button"
                            @click="confirmBulkDelete()"
                            class="btn-editorial inline-flex items-center justify-center min-h-[36px] px-3.5 py-1.5 rounded-[10px] border border-danger bg-danger text-white text-[13.5px] font-medium hover:bg-danger-dark cursor-pointer"
                        >
                            <span x-text="'Hapus Terpilih (' + selectedIds.length + ')'"></span>
                        </button>
                    </div>
                </div>

                {{-- Grid Foto --}}
                <div class="p-5 sm:p-6">
                    <div
                        x-show="photos.length > 0"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"
                    >
                        <template x-for="(photo, index) in photos" :key="photo.id">
                            <article
                                draggable="true"
                                @dragstart="onPhotoDragStart($event, photo.id)"
                                @dragover="onPhotoDragOver($event, photo.id)"
                                @drop="onPhotoDrop($event, photo.id)"
                                @dragend="onPhotoDragEnd()"
                                :class="{
                                    'ring-2 ring-navy border-navy': isSelected(photo.id),
                                    'ring-2 ring-gold border-gold bg-gold-soft/30': dragOverPhotoId === photo.id,
                                    'opacity-60': dragPhotoId === photo.id,
                                }"
                                class="admin-subcard overflow-hidden flex flex-col cursor-grab active:cursor-grabbing"
                            >
                                {{-- Thumbnail 4:3 + Kontrol Overlay --}}
                                <div class="relative aspect-editorial-card bg-slate-100 overflow-hidden group">
                                    <img
                                        :src="photo.thumb_url"
                                        :alt="photo.effective_alt_text"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    >

                                    {{-- Checkbox Bulk Select --}}
                                    <label
                                        class="absolute top-1 left-1 inline-flex h-10 w-10 items-center justify-center rounded-lg cursor-pointer"
                                        :title="'Pilih foto urutan #' + (index + 1)"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="isSelected(photo.id)"
                                            @change="toggleSelect(photo.id)"
                                            :aria-label="'Pilih foto urutan #' + (index + 1)"
                                            class="h-4.5 w-4.5 rounded border-white/90 bg-white/95 text-navy shadow-sm focus:ring-navy cursor-pointer"
                                        >
                                    </label>

                                    {{-- Indikator Urutan & Sampul --}}
                                    <div class="absolute top-2.5 right-2.5 flex items-center gap-1.5">
                                        <span
                                            x-show="photo.is_cover"
                                            class="inline-flex items-center gap-1 rounded-[6px] bg-navy-950/90 text-gold-light border border-gold/40 px-2 py-0.5 text-[11px] font-semibold shadow-sm"
                                        >
                                            Sampul
                                        </span>
                                        <span
                                            class="inline-flex items-center rounded-[6px] bg-navy-950/75 text-white px-1.5 py-0.5 text-[11px] font-medium tabular-nums"
                                            x-text="'#' + (index + 1)"
                                        ></span>
                                    </div>
                                </div>

                                {{-- Ringkasan Metadata --}}
                                <div class="p-3.5 flex-1 flex flex-col justify-between gap-3">
                                    <div class="space-y-1 min-w-0">
                                        <p
                                            x-show="photo.caption"
                                            x-text="photo.caption"
                                            class="text-[13px] font-medium text-navy-950 leading-snug line-clamp-2"
                                        ></p>
                                        <p
                                            x-show="!photo.caption"
                                            class="text-[13px] italic text-slate-400"
                                        >
                                            Belum ada caption foto
                                        </p>

                                        <div class="flex items-center gap-1.5 text-[11.5px]">
                                            <span
                                                x-show="photo.alt_text"
                                                class="inline-flex items-center gap-1 text-teal-dark font-medium"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                Alt text terisi
                                            </span>
                                            <span
                                                x-show="!photo.alt_text"
                                                class="text-slate-400"
                                            >
                                                Alt text fallback judul album
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Bar Aksi Foto (Aksesibel Keyboard) --}}
                                    <div class="pt-3 border-t border-navy-900/[0.06] space-y-2">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <div class="inline-flex items-center gap-1" role="group" :aria-label="'Atur urutan foto #' + (index + 1)">
                                                <button
                                                    type="button"
                                                    @click="movePhoto(index, -1)"
                                                    :disabled="index === 0 || reordering"
                                                    :aria-label="'Pindahkan foto #' + (index + 1) + ' lebih awal'"
                                                    title="Pindahkan lebih awal"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-[8px] border border-navy-900/10 bg-white text-navy-900 hover:bg-slate-50 disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
                                                >
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="movePhoto(index, 1)"
                                                    :disabled="index === photos.length - 1 || reordering"
                                                    :aria-label="'Pindahkan foto #' + (index + 1) + ' lebih akhir'"
                                                    title="Pindahkan lebih akhir"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-[8px] border border-navy-900/10 bg-white text-navy-900 hover:bg-slate-50 disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
                                                >
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/>
                                                    </svg>
                                                </button>
                                            </div>

                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    @click="openEditModal(photo)"
                                                    class="admin-action-link border border-navy-900/10 bg-white"
                                                >
                                                    Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="confirmDeleteSingle(photo)"
                                                    :aria-label="'Hapus foto #' + (index + 1)"
                                                    class="admin-action-link-danger border border-red-200/70 bg-red-50/60"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>

                                        <button
                                            type="button"
                                            @click="setAsCover(photo)"
                                            :disabled="photo.is_cover || busyPhotoId === photo.id"
                                            :class="photo.is_cover
                                                ? 'border-teal/30 bg-teal-soft text-teal-dark cursor-default'
                                                : 'border-navy-900/10 bg-slate-50/80 text-navy-900 hover:border-navy/30 hover:bg-navy-50 cursor-pointer'"
                                            class="w-full inline-flex items-center justify-center min-h-[34px] px-3 rounded-[9px] border text-[12.5px] font-medium transition-colors duration-150 disabled:opacity-90"
                                        >
                                            <span x-show="photo.is_cover">Sampul Album Aktif</span>
                                            <span x-show="!photo.is_cover && busyPhotoId !== photo.id">Jadikan Sampul Album</span>
                                            <span x-show="busyPhotoId === photo.id" x-cloak>Menyimpan...</span>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    {{-- Empty State saat belum ada foto di album --}}
                    <div x-show="photos.length === 0" x-cloak>
                        <x-empty-state
                            icon="photo"
                            :compact="true"
                            title="Belum ada foto dalam album ini"
                            description="Tarik foto ke area unggah di atas atau tekan tombol Pilih Foto dari Perangkat. Foto pertama yang berhasil diunggah otomatis menjadi sampul album."
                        />
                    </div>
                </div>
            </div>

            {{-- Modal Edit Caption, Alt Text & Urutan Foto --}}
            <div
                x-show="editModal.open"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-120"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click.self="closeEditModal()"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-950/60"
            >
                <div
                    x-ref="editDialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="edit-photo-modal-title"
                    class="admin-modal-panel w-full max-w-lg p-6 space-y-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="edit-photo-modal-title" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                                Edit Metadata Foto
                            </h3>
                            <p class="mt-0.5 text-[13px] text-ink-muted">
                                Lengkapi keterangan foto dan teks alternatif (alt text) untuk aksesibilitas pembaca layar.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="closeEditModal()"
                            aria-label="Tutup modal edit foto"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-md text-ink-muted hover:text-ink-900 hover:bg-warm-stone cursor-pointer"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                            </svg>
                        </button>
                    </div>

                    <div class="flex items-center gap-3.5 rounded-[12px] border border-navy-900/[0.08] bg-slate-50/80 p-3">
                        <div class="admin-thumb w-20 aspect-editorial-card shrink-0">
                            <img :src="editModal.thumbUrl" alt="" class="h-full w-full object-cover">
                        </div>
                        <p class="text-[13px] text-slate-600 leading-snug">
                            Perubahan caption dan alt text langsung tersimpan ke database tanpa mengunggah ulang file WebP.
                        </p>
                    </div>

                    <form @submit.prevent="savePhotoEdit()" class="space-y-4">
                        <div class="space-y-1.5">
                            <label for="edit-photo-caption" class="block text-[14px] font-medium text-ink-900">
                                Caption Singkat
                            </label>
                            <textarea
                                x-ref="editCaptionInput"
                                id="edit-photo-caption"
                                x-model="editModal.caption"
                                rows="3"
                                maxlength="255"
                                placeholder="Keterangan momen foto yang tampil di lightbox (maks. 255 karakter)."
                                class="editorial-field px-3.5 py-2.5 text-[15px] leading-relaxed"
                            ></textarea>
                            <p
                                x-show="editModal.errors.caption"
                                role="alert"
                                class="text-[13px] font-medium text-danger"
                                x-text="editModal.errors.caption?.[0]"
                            ></p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="edit-photo-alt" class="block text-[14px] font-medium text-ink-900">
                                Teks Alternatif (<code class="font-mono text-[12px]">alt_text</code>)
                            </label>
                            <input
                                id="edit-photo-alt"
                                type="text"
                                x-model="editModal.alt_text"
                                maxlength="255"
                                placeholder="Deskripsikan isi visual foto secara ringkas dan objektif."
                                class="editorial-field px-3.5 py-2.5 text-[15px]"
                            >
                            <p class="text-[12px] text-ink-muted">
                                Membantu aksesibilitas dan SEO. Jika dikosongkan, sistem menggunakan caption atau judul album.
                            </p>
                            <p
                                x-show="editModal.errors.alt_text"
                                role="alert"
                                class="text-[13px] font-medium text-danger"
                                x-text="editModal.errors.alt_text?.[0]"
                            ></p>
                        </div>

                        <div class="max-w-[180px] space-y-1.5">
                            <label for="edit-photo-sort" class="block text-[14px] font-medium text-ink-900">
                                Urutan Tampil
                            </label>
                            <input
                                id="edit-photo-sort"
                                type="number"
                                min="0"
                                max="99999"
                                step="1"
                                x-model.number="editModal.sort_order"
                                class="editorial-field px-3.5 py-2.5 text-[15px] tabular-nums"
                            >
                            <p
                                x-show="editModal.errors.sort_order"
                                role="alert"
                                class="text-[13px] font-medium text-danger"
                                x-text="editModal.errors.sort_order?.[0]"
                            ></p>
                        </div>

                        <div class="pt-3 border-t border-navy-900/[0.07] flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                            <button
                                type="button"
                                @click="closeEditModal()"
                                :disabled="editModal.saving"
                                class="btn-editorial inline-flex items-center justify-center min-h-[40px] px-4 rounded-[10px] border border-navy-900/12 bg-white text-navy-900 text-[14px] font-medium hover:bg-slate-50 cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="editModal.saving"
                                :aria-busy="editModal.saving.toString()"
                                class="btn-editorial inline-flex items-center justify-center min-h-[40px] px-4 rounded-[10px] border border-navy bg-navy text-white text-[14px] font-medium hover:bg-navy-800 disabled:opacity-55 cursor-pointer"
                            >
                                <span x-text="editModal.saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Konfirmasi Hapus Foto (Satuan / Bulk Delete) --}}
            <div
                x-show="deleteModal.open"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-120"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click.self="closeDeleteModal()"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-950/60"
            >
                <div
                    x-ref="deleteDialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="delete-photo-modal-title"
                    aria-describedby="delete-photo-modal-desc"
                    class="admin-modal-panel w-full max-w-md p-6"
                >
                    <div class="space-y-1.5">
                        <h3 id="delete-photo-modal-title" class="text-[17px] font-semibold text-navy-950 tracking-tight leading-snug" x-text="deleteModal.title"></h3>
                        <p id="delete-photo-modal-desc" class="text-[13.5px] text-slate-600 leading-relaxed" x-text="deleteModal.message"></p>
                    </div>

                    <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <button
                            x-ref="cancelDeleteButton"
                            type="button"
                            @click="closeDeleteModal()"
                            :disabled="deleteModal.deleting"
                            class="btn-editorial inline-flex items-center justify-center min-h-[40px] px-4 rounded-[10px] border border-navy-900/12 bg-white text-navy-900 text-[14px] font-medium hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>

                        <button
                            type="button"
                            @click="executeDelete()"
                            :disabled="deleteModal.deleting"
                            :aria-busy="deleteModal.deleting.toString()"
                            class="btn-editorial inline-flex items-center justify-center min-h-[40px] px-4 rounded-[10px] border border-danger bg-danger text-white text-[14px] font-medium hover:bg-danger-dark disabled:opacity-55 cursor-pointer"
                        >
                            <span x-text="deleteModal.deleting ? 'Menghapus...' : deleteModal.confirmText"></span>
                        </button>
                    </div>
                </div>
            </div>

            <script id="album-photo-manager-data" type="application/json">@json($photoManagerPayload)</script>
        </section>
    </div>
@endsection

@push('modals')
    <x-confirm-modal name="delete-album" />
@endpush

@push('scripts')
    @vite('resources/js/admin-album-photos.js')
@endpush
