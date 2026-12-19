@php
    use App\Enums\InstagramPostType;
    use App\Enums\PublishStatus;

    $isEdit = isset($highlight) && $highlight !== null;
    $initialPostUrl = (string) old('post_url', $isEdit ? $highlight->post_url : '');
    $initialPostType = (string) old(
        'post_type',
        $isEdit ? $highlight->post_type->value : InstagramPostType::Post->value
    );
    $initialCaption = (string) old('caption', $isEdit ? ($highlight->caption ?? '') : '');
    $initialPostedAt = (string) old(
        'posted_at',
        $isEdit ? ($highlight->posted_at?->format('Y-m-d') ?? '') : ($defaultPostedAt ?? now()->format('Y-m-d'))
    );
    $initialSortOrder = (string) old('sort_order', $isEdit ? $highlight->sort_order : ($nextSortOrder ?? 1));
    $initialStatus = (string) old(
        'status',
        $isEdit ? $highlight->status->value : PublishStatus::Draft->value
    );
    $initialCleared = filter_var(
        old('is_cleared_for_public', $isEdit ? $highlight->is_cleared_for_public : false),
        FILTER_VALIDATE_BOOLEAN
    );

    $postTypeOptions = [];
    foreach ($postTypes as $type) {
        $postTypeOptions[$type->value] = $type->label();
    }

    $maxMb = (int) round(($maxUploadKb ?? 10240) / 1024);
@endphp

@if ($errors->any())
    <x-alert type="error" class="mb-6">
        Penyimpanan highlight Instagram belum berhasil. Mohon periksa pesan validasi pada kolom yang ditandai di bawah ini.
    </x-alert>
@endif

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    x-data="editorialInstagramForm(@js([
        'postUrl' => $initialPostUrl,
        'status' => $initialStatus,
        'cleared' => $initialCleared,
    ]))"
    class="space-y-8"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Bagian 1: Informasi Postingan Instagram --}}
    <section aria-labelledby="heading-ig-metadata" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-ig-metadata" class="font-editorial text-xl font-medium text-navy-900">
                Detail Postingan Instagram
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Tempel tautan langsung dari akun resmi <span class="font-medium text-ink-900">@lapasperempuansemarang</span>. Sistem hanya menerima domain resmi <code class="font-mono text-[12px]">instagram.com</code> atau <code class="font-mono text-[12px]">www.instagram.com</code>.
            </p>
        </div>

        <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
            <div class="space-y-2">
                <x-form-input
                    name="post_url"
                    type="url"
                    label="URL Postingan Instagram"
                    :value="$initialPostUrl"
                    x-model="postUrl"
                    placeholder="https://www.instagram.com/p/KodePostingan/"
                    maxlength="500"
                    hint="Format didukung: /p/..., /reel/..., /reels/..., atau /tv/... dari domain instagram.com."
                    :required="true"
                />

                <div x-show="urlState !== 'empty'" x-cloak class="flex items-center gap-2 text-[13px]" aria-live="polite">
                    <span
                        x-show="urlState === 'valid'"
                        class="inline-flex items-center gap-1.5 rounded-full border border-success-border bg-success-soft px-2.5 py-0.5 font-medium text-success"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-success" aria-hidden="true"></span>
                        <span>Domain Instagram terverifikasi</span>
                    </span>

                    <span
                        x-show="urlState === 'invalid'"
                        class="inline-flex items-center gap-1.5 rounded-full border border-danger-border bg-danger-soft px-2.5 py-0.5 font-medium text-danger"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-danger" aria-hidden="true"></span>
                        <span>Gunakan tautan postingan langsung dari instagram.com (/p/ atau /reel/)</span>
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <x-form-select
                    name="post_type"
                    label="Tipe Konten"
                    :options="$postTypeOptions"
                    :selected="$initialPostType"
                    :required="true"
                />

                <x-form-input
                    name="posted_at"
                    type="date"
                    label="Tanggal Posting"
                    :value="$initialPostedAt"
                    hint="Opsional — ditampilkan di kartu."
                />

                <x-form-input
                    name="sort_order"
                    type="number"
                    label="Urutan Tampil"
                    :value="$initialSortOrder"
                    min="0"
                    max="99999"
                    hint="Angka lebih kecil tampil lebih awal."
                    :required="true"
                />
            </div>

            <x-form-textarea
                name="caption"
                label="Cuplikan Caption Ringkas"
                :value="$initialCaption"
                :rows="4"
                maxlength="2200"
                placeholder="Ringkasan singkat isi unggahan untuk ditampilkan di bawah thumbnail..."
                hint="Opsional — disarankan 1–2 kalimat padat agar serasi dengan kartu feed 4:5."
            />
        </div>
    </section>

    {{-- Bagian 2: Thumbnail Lokal WebP --}}
    <section aria-labelledby="heading-ig-thumbnail" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-ig-thumbnail" class="font-editorial text-xl font-medium text-navy-900">
                Thumbnail Lokal (WebP)
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Menyimpan thumbnail di server lokal menjamin grid Instagram tetap cepat dan tidak pernah blank meski kebijakan API pihak ketiga berubah. Foto otomatis dikonversi ke WebP dan metadata EXIF dihapus.
            </p>
        </div>

        <div
            class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6"
            x-data="editorialImageField(@js([
                'initialUrl' => $isEdit ? ($highlight->thumbnail_url ?? '') : '',
                'maxUploadKb' => $maxUploadKb ?? 10240,
            ]))"
        >
            <div class="flex flex-col sm:flex-row items-start gap-5">
                {{-- Pratinjau Rasio 4:5 --}}
                <div class="w-36 shrink-0">
                    <p class="text-[13px] font-medium text-ink-muted mb-2">Pratinjau (4:5)</p>
                    <div class="aspect-instagram w-full rounded-md overflow-hidden border border-hairline bg-warm-stone flex items-center justify-center">
                        <template x-if="activePreviewUrl !== ''">
                            <img
                                :src="activePreviewUrl"
                                alt="Pratinjau thumbnail highlight Instagram"
                                class="h-full w-full object-cover"
                            >
                        </template>
                        <template x-if="activePreviewUrl === ''">
                            <div class="p-3 text-center text-ink-muted/75">
                                <svg class="mx-auto h-7 w-7 mb-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="5"/>
                                    <circle cx="12" cy="12" r="4"/>
                                    <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                </svg>
                                <span class="block text-[12px]">Belum ada gambar</span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Input Unggah File --}}
                <div class="flex-1 min-w-0 w-full space-y-3">
                    <div>
                        <label for="thumbnail" class="block text-[14px] font-medium text-ink-900 mb-1.5">
                            <span>{{ $isEdit ? 'Ganti Thumbnail (Opsional)' : 'Unggah Thumbnail Lokal' }}</span>
                            @if (! $isEdit)
                                <span class="text-danger ml-0.5" aria-hidden="true">*</span>
                                <span class="sr-only">(wajib diisi)</span>
                            @endif
                        </label>

                        <input
                            x-ref="fileInput"
                            id="thumbnail"
                            name="thumbnail"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,.heic,.heif,image/jpeg,image/png,image/webp,image/heic,image/heif"
                            @change="onFileChange($event)"
                            :disabled="converting"
                            @if (! $isEdit) required aria-required="true" @endif
                            @if ($errors->has('thumbnail')) aria-invalid="true" aria-describedby="thumbnail-hint thumbnail-error" @else aria-describedby="thumbnail-hint" @endif
                            class="block w-full text-[14px] text-ink-700 file:mr-3 file:min-h-[44px] file:rounded-md file:border file:border-hairline file:bg-warm-stone file:px-4 file:py-2 file:text-[14px] file:font-medium file:text-navy-900 hover:file:bg-[#EAE6DD] file:cursor-pointer cursor-pointer rounded-md border border-hairline bg-surface p-1.5"
                        >

                        <p id="thumbnail-hint" class="mt-2 text-[13px] text-ink-muted leading-snug">
                            Format JPG, PNG, WebP, atau HEIC (maks. {{ $maxMb }} MB). Rekomendasi rasio 4:5 (potret) atau 1:1.
                            @if ($isEdit)
                                Biarkan kosong untuk mempertahankan thumbnail saat ini; mengunggah file baru otomatis menghapus file lama.
                            @endif
                        </p>
                    </div>

                    <div x-show="converting" x-cloak role="status" class="flex items-center gap-2 rounded-md border border-navy-100 bg-navy-50 px-3 py-2 text-[13px] font-medium text-navy-900">
                        <svg class="h-4 w-4 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" class="opacity-25"/>
                            <path stroke-linecap="round" d="M21 12a9 9 0 00-9-9"/>
                        </svg>
                        <span>Mengonversi foto HEIC (<strong x-text="fileName"></strong>)...</span>
                    </div>

                    <div x-show="!converting && fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-teal-border bg-teal-soft/60 px-3 py-2 text-[13px] text-teal-dark">
                        <span class="truncate">
                            Berkas dipilih: <strong x-text="fileName"></strong> (<span x-text="fileSizeText"></span>)
                        </span>
                        <button
                            type="button"
                            @click="clearSelection()"
                            class="text-[13px] font-medium text-navy-900 underline underline-offset-2 hover:text-danger cursor-pointer"
                        >
                            Batalkan pilihan
                        </button>
                    </div>

                    <p x-show="clientError !== ''" x-cloak role="alert" class="text-[13px] font-medium text-danger" x-text="clientError"></p>

                    @error('thumbnail')
                        <p id="thumbnail-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-danger leading-snug">
                            <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>
            </div>
        </div>
    </section>

    {{-- Bagian 3: Status Publikasi & Checklist Izin Publikasi (FR-13) --}}
    <section aria-labelledby="heading-ig-publication" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-ig-publication" class="font-editorial text-xl font-medium text-navy-900">
                Status &amp; Izin Publikasi
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Highlight hanya muncul di landing page publik apabila berstatus <strong>Publik</strong> dan telah dicentang konfirmasi izin publikasinya.
            </p>
        </div>

        <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
            <div class="max-w-xs">
                <x-form-select
                    name="status"
                    label="Status Publikasi"
                    :options="[
                        PublishStatus::Draft->value => 'Draft (Disembunyikan dari Publik)',
                        PublishStatus::Published->value => 'Publik (Tampil di Website)',
                    ]"
                    :selected="$initialStatus"
                    x-model="status"
                    :required="true"
                />
            </div>

            <div
                :class="needsClearanceWarning ? 'border-danger-border bg-danger-soft/60' : (cleared ? 'border-teal-border bg-teal-soft/55' : 'border-hairline bg-warm-paper/75')"
                class="rounded-md border p-4 transition-colors duration-150"
            >
                <input type="hidden" name="is_cleared_for_public" value="0">

                <label for="is_cleared_for_public" class="flex items-start gap-3.5 cursor-pointer">
                    <input
                        id="is_cleared_for_public"
                        name="is_cleared_for_public"
                        type="checkbox"
                        value="1"
                        x-model="cleared"
                        @checked($initialCleared)
                        @if ($errors->has('is_cleared_for_public')) aria-invalid="true" aria-describedby="clearance-hint clearance-error" @else aria-describedby="clearance-hint" @endif
                        class="mt-1 h-5 w-5 shrink-0 rounded border-border-strong text-navy focus:ring-navy/30 cursor-pointer"
                    >
                    <span class="space-y-1">
                        <span class="block text-[14px] font-semibold text-navy-900 leading-snug">
                            Konfirmasi Checklist Izin Publikasi (Wajib untuk Status Publik)
                        </span>
                        <span id="clearance-hint" class="block text-[14px] text-ink-700 leading-relaxed">
                            Saya memastikan unggahan Instagram dan thumbnail ini telah memperoleh izin publikasi serta menghormati privasi WBP dan keamanan fasilitas pemasyarakatan.
                        </span>
                    </span>
                </label>

                <div
                    x-show="needsClearanceWarning"
                    x-cloak
                    role="alert"
                    class="mt-3 pt-3 border-t border-danger-border/70 flex items-start gap-2 text-[13px] font-medium text-danger"
                >
                    <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17.2A1.8 1.8 0 004.4 20h15.2a1.8 1.8 0 001.6-2.8L13.7 4.3a1.9 1.9 0 00-3.4 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.5v4m0 3h.01"/>
                    </svg>
                    <span>
                        Highlight Instagram tidak dapat disimpan dengan status <strong>Publik</strong> sebelum kotak konfirmasi izin publikasi dicentang.
                    </span>
                </div>

                @error('is_cleared_for_public')
                    <p id="clearance-error" role="alert" class="mt-3 pt-3 border-t border-danger-border/70 flex items-start gap-2 text-[13px] font-medium text-danger">
                        <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="pt-3 border-t border-hairline flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                <x-button variant="secondary" :href="route('admin.instagram.index')">
                    Batal
                </x-button>

                <x-button type="submit" variant="primary">
                    {{ $submitLabel }}
                </x-button>
            </div>
        </div>
    </section>
</form>

@push('scripts')
    @vite('resources/js/admin-media-forms.js')
@endpush
