@php
    use App\Enums\InstagramPostType;
    use App\Enums\PublishStatus;

    $isEdit = isset($highlight) && $highlight !== null;
    $instagramHandle = trim((string) site_setting('instagram_handle', '@lapasperempuansemarang')) ?: '@lapasperempuansemarang';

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
    <x-alert type="error" class="mb-5 rounded-[14px]">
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
    class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Kolom Kiri: Form Editor --}}
    <div
        class="xl:col-span-8 space-y-5"
        x-data="{
            previewCaption: @js($initialCaption),
            previewType: @js($initialPostType),
            previewDate: @js($initialPostedAt),
            previewUrl: @js($isEdit ? ($highlight->thumbnail_url ?? '') : ''),
            typeLabel() {
                const map = { post: 'Post', carousel: 'Carousel', reels: 'Reels' };
                return map[this.previewType] || 'Post';
            },
            formatDateId() {
                if (!this.previewDate) return 'Tanggal belum diisi';
                const parts = this.previewDate.split('-');
                if (parts.length !== 3) return this.previewDate;
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const m = parseInt(parts[1], 10) - 1;
                return `${parseInt(parts[2], 10)} ${months[m] || parts[1]} ${parts[0]}`;
            }
        }"
        @ig-preview-image.window="previewUrl = $event.detail"
        @ig-preview-caption.window="previewCaption = $event.detail"
        @ig-preview-type.window="previewType = $event.detail"
        @ig-preview-date.window="previewDate = $event.detail"
    >
        {{-- Card 1: Detail Postingan --}}
        <section aria-labelledby="heading-ig-metadata" class="admin-card p-5 sm:p-6 space-y-5">
            <div class="pb-4 border-b border-navy-900/[0.06]">
                <h2 id="heading-ig-metadata" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                    Detail Postingan Instagram
                </h2>
                <p class="mt-0.5 text-[13px] text-slate-500 leading-relaxed">
                    Tempel tautan langsung dari akun resmi <span class="font-medium text-navy-900">{{ $instagramHandle }}</span>.
                </p>
            </div>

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

                <div x-show="urlState !== 'empty'" x-cloak class="flex items-center gap-2 text-[12.5px]" aria-live="polite">
                    <span
                        x-show="urlState === 'valid'"
                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 ring-1 ring-inset ring-emerald-600/20 px-2.5 py-0.5 font-medium text-emerald-800"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        <span>Domain Instagram valid</span>
                    </span>

                    <span
                        x-show="urlState === 'invalid'"
                        class="inline-flex items-center gap-1.5 rounded-full bg-red-50 ring-1 ring-inset ring-red-600/20 px-2.5 py-0.5 font-medium text-red-700"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-red-500" aria-hidden="true"></span>
                        <span>Gunakan tautan postingan instagram.com (/p/ atau /reel/)</span>
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-form-select
                    name="post_type"
                    label="Tipe Konten"
                    :options="$postTypeOptions"
                    :selected="$initialPostType"
                    @change="$dispatch('ig-preview-type', $event.target.value)"
                    :required="true"
                />

                <x-form-input
                    name="posted_at"
                    type="date"
                    label="Tanggal Posting"
                    :value="$initialPostedAt"
                    @input="$dispatch('ig-preview-date', $event.target.value)"
                    hint="Opsional — tampil di kartu."
                />

                <x-form-input
                    name="sort_order"
                    type="number"
                    label="Urutan Tampil"
                    :value="$initialSortOrder"
                    min="0"
                    max="99999"
                    hint="Angka kecil tampil duluan."
                    :required="true"
                />
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="caption" class="block text-[14px] font-medium text-ink-900">
                        Cuplikan Caption Ringkas
                    </label>
                    <span class="text-[12px] text-slate-500 tabular-nums" x-text="`${previewCaption.length} / 2200`"></span>
                </div>

                <textarea
                    id="caption"
                    name="caption"
                    rows="4"
                    maxlength="2200"
                    placeholder="Ringkasan singkat isi unggahan untuk ditampilkan di bawah thumbnail..."
                    @input="$dispatch('ig-preview-caption', $event.target.value)"
                    @if ($errors->has('caption')) aria-invalid="true" aria-describedby="caption-hint caption-error" @else aria-describedby="caption-hint" @endif
                    class="editorial-field px-3.5 py-2.5 text-base sm:text-[15px] leading-relaxed placeholder:text-ink-muted/70"
                >{{ $initialCaption }}</textarea>

                <p id="caption-hint" class="text-[12.5px] text-slate-500 leading-snug">
                    Opsional — 1–2 kalimat singkat agar kartu 4:5 tetap rapi.
                </p>

                @error('caption')
                    <p id="caption-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-danger leading-snug">
                        <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>
        </section>

        {{-- Card 2: Thumbnail Lokal WebP --}}
        <section
            aria-labelledby="heading-ig-thumbnail"
            class="admin-card p-5 sm:p-6 space-y-4"
            x-data="editorialImageField(@js([
                'initialUrl' => $isEdit ? ($highlight->thumbnail_url ?? '') : '',
                'maxUploadKb' => $maxUploadKb ?? 10240,
            ]))"
            x-effect="$dispatch('ig-preview-image', activePreviewUrl)"
        >
            <div class="pb-4 border-b border-navy-900/[0.06]">
                <h2 id="heading-ig-thumbnail" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                    Thumbnail Lokal (WebP)
                </h2>
                <p class="mt-0.5 text-[13px] text-slate-500 leading-relaxed">
                    Disimpan lokal dalam format WebP tanpa metadata EXIF agar cepat dan tidak bergantung CDN Instagram.
                </p>
            </div>

            <div class="admin-upload-zone p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="shrink-0 inline-flex h-12 w-12 items-center justify-center rounded-xl bg-navy-50 text-navy-800">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
                        </svg>
                    </div>

                    <div class="flex-1 min-w-0 space-y-1.5">
                        <label for="thumbnail" class="block text-[14px] font-semibold text-navy-950 cursor-pointer">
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
                            class="block w-full text-[13px] text-slate-700 file:mr-3 file:min-h-[34px] file:rounded-lg file:border file:border-navy-900/12 file:bg-white file:px-3 file:py-1 file:text-[12.5px] file:font-semibold file:text-navy-900 hover:file:bg-navy-50 file:cursor-pointer cursor-pointer"
                        >

                        <p id="thumbnail-hint" class="text-[12px] text-slate-500 leading-snug">
                            JPG, PNG, WebP, atau HEIC (maks. {{ $maxMb }} MB). Rasio ideal 4:5 atau 1:1.
                            @if ($isEdit)
                                Kosongkan untuk mempertahankan gambar saat ini.
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <div x-show="converting" x-cloak role="status" class="flex items-center gap-2 rounded-[10px] border border-navy-900/10 bg-navy-50/80 px-3.5 py-2.5 text-[13px] font-medium text-navy-900">
                <svg class="h-4 w-4 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" class="opacity-25"/>
                    <path stroke-linecap="round" d="M21 12a9 9 0 00-9-9"/>
                </svg>
                <span>Mengonversi foto HEIC (<strong x-text="fileName"></strong>)...</span>
            </div>

            <div x-show="!converting && fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-[10px] border border-teal/25 bg-teal-soft/65 px-3.5 py-2.5 text-[13px] text-teal-dark">
                <span class="truncate">
                    Berkas dipilih: <strong x-text="fileName"></strong> (<span x-text="fileSizeText"></span>)
                </span>
                <button
                    type="button"
                    @click="clearSelection()"
                    class="text-[12.5px] font-semibold text-navy-900 underline underline-offset-2 hover:text-danger cursor-pointer"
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
        </section>

        {{-- Card 3: Status & Izin Publikasi --}}
        <section aria-labelledby="heading-ig-publication" class="admin-card p-5 sm:p-6 space-y-5">
            <div class="pb-4 border-b border-navy-900/[0.06]">
                <h2 id="heading-ig-publication" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                    Status &amp; Izin Publikasi
                </h2>
                <p class="mt-0.5 text-[13px] text-slate-500 leading-relaxed">
                    Status <strong class="text-navy-900">Publik</strong> memerlukan konfirmasi izin tayang terlebih dahulu.
                </p>
            </div>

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
                :class="needsClearanceWarning ? 'border-red-300/80 bg-red-50/75' : (cleared ? 'border-teal/35 bg-teal-soft/70' : 'border-navy-900/10 bg-white/55')"
                class="rounded-[12px] border p-4 transition-colors duration-150"
            >
                <input type="hidden" name="is_cleared_for_public" value="0">

                <label for="is_cleared_for_public" class="flex items-start gap-3 cursor-pointer">
                    <input
                        id="is_cleared_for_public"
                        name="is_cleared_for_public"
                        type="checkbox"
                        value="1"
                        x-model="cleared"
                        @checked($initialCleared)
                        @if ($errors->has('is_cleared_for_public')) aria-invalid="true" aria-describedby="clearance-hint clearance-error" @else aria-describedby="clearance-hint" @endif
                        class="mt-0.5 h-4.5 w-4.5 shrink-0 rounded border-slate-300 text-navy focus:ring-navy/30 cursor-pointer"
                    >
                    <span class="space-y-1">
                        <span class="block text-[13.5px] font-semibold text-navy-950 leading-snug">
                            Izin publikasi sudah diverifikasi
                        </span>
                        <span id="clearance-hint" class="block text-[13px] text-slate-600 leading-relaxed">
                            Unggahan dan thumbnail bebas detail keamanan sensitif serta menghormati privasi WBP.
                        </span>
                    </span>
                </label>

                <div
                    x-show="needsClearanceWarning"
                    x-cloak
                    role="alert"
                    class="mt-3 pt-3 border-t border-red-200/80 flex items-start gap-2 text-[13px] font-medium text-danger"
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
                    <p id="clearance-error" role="alert" class="mt-3 pt-3 border-t border-red-200/80 flex items-start gap-2 text-[13px] font-medium text-danger">
                        <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="pt-4 border-t border-navy-900/[0.06] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                <x-button variant="secondary" :href="route('admin.instagram.index')">
                    Batal
                </x-button>

                <x-button type="submit" variant="primary">
                    {{ $submitLabel }}
                </x-button>
            </div>
        </section>
    </div>

    {{-- Kolom Kanan: Pratinjau Langsung Kartu Instagram Profesional --}}
    <aside
        aria-label="Pratinjau langsung kartu Instagram"
        class="xl:col-span-4 xl:sticky xl:top-24 space-y-3"
        x-data="{
            previewCaption: @js($initialCaption),
            previewType: @js($initialPostType),
            previewDate: @js($initialPostedAt),
            previewUrl: @js($isEdit ? ($highlight->thumbnail_url ?? '') : ''),
            typeLabel() {
                const map = { post: 'Post', carousel: 'Carousel', reels: 'Reels' };
                return map[this.previewType] || 'Post';
            },
            formatDateId() {
                if (!this.previewDate) return 'Tanggal posting';
                const parts = this.previewDate.split('-');
                if (parts.length !== 3) return this.previewDate;
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const m = parseInt(parts[1], 10) - 1;
                return `${parseInt(parts[2], 10)} ${months[m] || parts[1]} ${parts[0]}`;
            }
        }"
        @ig-preview-image.window="previewUrl = $event.detail"
        @ig-preview-caption.window="previewCaption = $event.detail"
        @ig-preview-type.window="previewType = $event.detail"
        @ig-preview-date.window="previewDate = $event.detail"
    >
        <div class="flex items-center justify-between px-1">
            <h3 class="text-[13px] font-semibold uppercase tracking-wider text-slate-500">
                Pratinjau Kartu Publik
            </h3>
            <span class="text-[11.5px] font-medium text-slate-400">Rasio 4:5</span>
        </div>

        <article class="admin-ig-preview">
            {{-- Header ala Instagram Profesional --}}
            <div class="px-4 py-3 flex items-center justify-between gap-2 border-b border-navy-900/[0.06]">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="shrink-0 inline-flex h-8 w-8 items-center justify-center rounded-full bg-white ring-1 ring-navy-900/12 p-0.5">
                        <img
                            src="{{ site_logo_url() }}"
                            alt=""
                            class="h-full w-full object-contain rounded-full"
                        >
                    </span>
                    <div class="min-w-0">
                        <p class="text-[13px] font-semibold text-navy-950 truncate leading-tight">
                            {{ $instagramHandle }}
                        </p>
                        <p class="text-[11px] text-slate-500 leading-tight mt-0.5" x-text="formatDateId()"></p>
                    </div>
                </div>

                <span
                    class="inline-flex items-center rounded-full bg-navy-50 px-2.5 py-0.5 text-[11px] font-semibold text-navy-900 ring-1 ring-inset ring-navy-900/10"
                    x-text="typeLabel()"
                ></span>
            </div>

            {{-- Media 4:5 --}}
            <div class="aspect-instagram w-full bg-slate-100 flex items-center justify-center overflow-hidden">
                <template x-if="previewUrl !== ''">
                    <img
                        :src="previewUrl"
                        alt="Pratinjau thumbnail highlight Instagram"
                        class="h-full w-full object-cover"
                    >
                </template>
                <template x-if="previewUrl === ''">
                    <div class="p-6 text-center text-slate-400 space-y-2">
                        <svg class="mx-auto h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                            <circle cx="12" cy="12" r="4"/>
                            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                        </svg>
                        <p class="text-[12.5px] font-medium">Thumbnail 4:5 akan tampil di sini</p>
                    </div>
                </template>
            </div>

            {{-- Footer Caption + Status --}}
            <div class="p-4 space-y-3">
                <p class="text-[13px] text-slate-700 leading-relaxed line-clamp-3 min-h-[2.6rem]" x-text="previewCaption.trim() !== '' ? previewCaption : 'Cuplikan caption akan muncul di sini saat Anda mengetik...'"></p>

                <div class="pt-3 border-t border-navy-900/[0.06] flex items-center justify-between gap-2 text-[12px]">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 font-medium ring-1 ring-inset"
                        :class="status === 'published'
                            ? 'bg-emerald-50 text-emerald-800 ring-emerald-600/20'
                            : 'bg-amber-50 text-amber-900 ring-amber-600/20'"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full"
                            :class="status === 'published' ? 'bg-emerald-500' : 'bg-amber-500'"
                        ></span>
                        <span x-text="status === 'published' ? 'Publik' : 'Draft'"></span>
                    </span>

                    <span
                        class="inline-flex items-center gap-1 font-medium"
                        :class="cleared ? 'text-teal-dark' : 'text-red-700'"
                    >
                        <span x-text="cleared ? 'Izin Terverifikasi' : 'Belum Izin'"></span>
                    </span>
                </div>
            </div>
        </article>
    </aside>
</form>

@push('scripts')
    @vite('resources/js/admin-media-forms.js')
@endpush
