@php
    use App\Enums\PublishStatus;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $isEdit = isset($video) && $video !== null;
    $initialTitle = (string) old('title', $isEdit ? $video->title : '');
    $initialSlug = (string) old('slug', $isEdit ? $video->slug : '');
    $initialCategoryLabel = (string) old('category_label', $isEdit ? ($video->category_label ?? '') : '');
    $initialRenameCategoryGlobally = filter_var(old('rename_category_globally', false), FILTER_VALIDATE_BOOLEAN);
    $initialEmbedUrl = (string) old('embed_url', $isEdit ? ($video->embed_url ?? '') : '');
    $initialVideoDate = (string) old(
        'video_date',
        $isEdit
            ? ($video->video_date?->format('Y-m-d') ?? $video->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'))
            : ($defaultVideoDate ?? now()->format('Y-m-d'))
    );
    $initialSynopsis = (string) old('synopsis', $isEdit ? ($video->synopsis ?? '') : '');
    $initialSortOrder = (string) old('sort_order', $isEdit ? $video->sort_order : ($nextSortOrder ?? 1));
    $initialFeatured = filter_var(
        old('is_featured', $isEdit ? $video->is_featured : false),
        FILTER_VALIDATE_BOOLEAN
    );
    $initialStatus = (string) old(
        'status',
        $isEdit ? $video->status->value : PublishStatus::Draft->value
    );
    $initialCleared = filter_var(
        old('is_cleared_for_public', $isEdit ? $video->is_cleared_for_public : false),
        FILTER_VALIDATE_BOOLEAN
    );
    $initialRemoveThumbnail = filter_var(old('remove_thumbnail', false), FILTER_VALIDATE_BOOLEAN);
    $initialRemoveVideoFile = filter_var(old('remove_video_file', false), FILTER_VALIDATE_BOOLEAN);

    $existingCustomThumbUrl = '';
    if ($isEdit && is_string($video->thumbnail_path) && trim($video->thumbnail_path) !== '') {
        $trimmed = trim($video->thumbnail_path);
        $existingCustomThumbUrl = Str::startsWith($trimmed, ['http://', 'https://'])
            ? $trimmed
            : Storage::disk((string) config('media.disk', 'public'))->url(ltrim($trimmed, '/'));
    }

    $existingVideoFileUrl = $isEdit ? ($video->video_file_url ?? '') : '';

    $maxMb = (int) round(($maxUploadKb ?? 20480) / 1024);
    $maxVideoMb = (int) round(($maxVideoUploadKb ?? 30720) / 1024);
@endphp

@if ($errors->any())
    <x-alert type="error" class="rounded-[14px]">
        Periksa kembali kolom yang ditandai sebelum menyimpan.
    </x-alert>
@endif

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    x-data="editorialVideoForm(@js([
        'source' => $initialTitle,
        'slug' => $initialSlug,
        'locked' => $isEdit || $initialSlug !== '',
        'embedUrl' => $initialEmbedUrl,
        'categoryLabel' => $initialCategoryLabel,
        'originalCategoryLabel' => $isEdit ? ($video->category_label ?? '') : '',
        'categoryOptions' => $categorySuggestions,
        'renameCategoryGlobally' => $initialRenameCategoryGlobally,
        'videoDate' => $initialVideoDate,
        'synopsis' => $initialSynopsis,
        'sortOrder' => $initialSortOrder,
        'thumbPreviewUrl' => $existingCustomThumbUrl,
        'hasLocalFile' => $existingVideoFileUrl !== '',
        'isFeatured' => $initialFeatured,
        'status' => $initialStatus,
        'cleared' => $initialCleared,
    ]))"
    @video-thumb="thumbPreviewUrl = $event.detail"
    @video-local="hasLocalFile = Boolean($event.detail)"
    class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Kolom Kiri: Form --}}
    <div class="xl:col-span-8 admin-card p-5 sm:p-6 space-y-6">
        {{-- Bagian 1: Informasi Video --}}
        <section aria-labelledby="heading-video-metadata" class="space-y-4">
            <h2 id="heading-video-metadata" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                Informasi Video
            </h2>

            <x-form-input
                name="title"
                label="Judul Video"
                :value="$initialTitle"
                x-model="source"
                @input="onSourceInput()"
                placeholder="Contoh: Profil Pembinaan Kemandirian"
                maxlength="200"
                :required="true"
            />

            <div class="space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="slug" class="block text-[14px] font-medium text-ink-900">
                        Slug
                    </label>
                    <button
                        type="button"
                        @click="regenerate()"
                        class="text-[12.5px] font-medium text-navy-700 hover:text-navy-950 underline underline-offset-2 cursor-pointer"
                    >
                        Buat otomatis
                    </button>
                </div>

                <input
                    id="slug"
                    name="slug"
                    type="text"
                    value="{{ $initialSlug }}"
                    x-model="slug"
                    @input="onSlugInput()"
                    maxlength="191"
                    placeholder="profil-pembinaan-kemandirian"
                    @if ($errors->has('slug')) aria-invalid="true" aria-describedby="slug-hint slug-error" @else aria-describedby="slug-hint" @endif
                    class="editorial-field px-3.5 py-2.5 text-[14px] placeholder:text-slate-400"
                >

                <p id="slug-hint" class="text-[12px] text-slate-500">
                    Kosongkan agar dibuat otomatis dari judul.
                </p>

                @error('slug')
                    <p id="slug-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <label
                            :for="categoryMode === 'manual' ? 'category_label' : 'video-category-select'"
                            class="block text-[14px] font-medium text-ink-900"
                        >
                            Kategori
                        </label>
                        <button
                            type="button"
                            @click="toggleCategoryMode()"
                            class="text-[12.5px] font-medium text-navy-700 hover:text-navy-950 underline underline-offset-2 cursor-pointer"
                            x-text="categoryMode === 'manual' ? 'Pilih dari daftar' : 'Input manual'"
                        ></button>
                    </div>

                    <select
                        id="video-category-select"
                        x-show="categoryMode !== 'manual'"
                        x-model="selectedCategoryOption"
                        @change="onCategorySelectChange($event)"
                        class="editorial-field px-3.5 py-2.5 pr-10 text-base sm:text-[15px]"
                    >
                        <option value="">Tanpa kategori</option>
                        @foreach ($categorySuggestions as $suggestion)
                            <option value="{{ $suggestion }}">{{ $suggestion }}</option>
                        @endforeach
                        <option value="__manual__">+ Tambah / ubah manual...</option>
                    </select>

                    <div x-show="categoryMode === 'manual'" x-cloak class="space-y-2">
                        <input
                            x-ref="categoryManualInput"
                            id="category_label"
                            name="category_label"
                            type="text"
                            value="{{ $initialCategoryLabel }}"
                            x-model="categoryLabel"
                            maxlength="80"
                            placeholder="Ketik nama kategori baru..."
                            @if ($errors->has('category_label')) aria-invalid="true" aria-describedby="category_label-error" @endif
                            class="editorial-field px-3.5 py-2.5 text-base sm:text-[15px] placeholder:text-ink-muted/70"
                        >

                        @if ($isEdit)
                            <div
                                x-show="originalCategoryLabel !== '' && categoryLabel.trim() !== '' && categoryLabel.trim().toLowerCase() !== originalCategoryLabel.toLowerCase()"
                                x-cloak
                                class="rounded-[12px] border border-navy-900/10 bg-navy-900/[0.03] p-2.5"
                            >
                                <input type="hidden" name="rename_category_globally" value="0">
                                <label for="rename_category_globally" class="flex items-start gap-2 text-[12px] text-navy-900 leading-snug cursor-pointer">
                                    <input
                                        id="rename_category_globally"
                                        name="rename_category_globally"
                                        type="checkbox"
                                        value="1"
                                        x-model="renameCategoryGlobally"
                                        class="mt-0.5 h-3.5 w-3.5 shrink-0 rounded border-slate-300 text-navy focus:ring-navy/30 cursor-pointer"
                                    >
                                    <span>
                                        Perbarui semua video berkategori &ldquo;<strong x-text="originalCategoryLabel"></strong>&rdquo; &amp; Kategori Kegiatan ke nama ini
                                    </span>
                                </label>
                            </div>
                        @endif
                    </div>

                    @error('category_label')
                        <p id="category_label-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <x-form-input
                    name="video_date"
                    type="date"
                    label="Tanggal"
                    :value="$initialVideoDate"
                    x-model="videoDate"
                    :required="true"
                />

                <x-form-input
                    name="sort_order"
                    type="number"
                    label="Urutan Tampil"
                    :value="$initialSortOrder"
                    x-model="sortOrder"
                    min="0"
                    max="99999"
                    :required="true"
                />
            </div>

            <x-form-textarea
                name="synopsis"
                label="Sinopsis"
                :value="$initialSynopsis"
                x-model="synopsis"
                :rows="3"
                maxlength="5000"
                placeholder="Ringkasan singkat isi video..."
            />
        </section>

        {{-- Bagian 2: Sumber Video --}}
        <section aria-labelledby="heading-video-embed" class="pt-5 border-t border-navy-900/[0.07] space-y-4">
            <h2 id="heading-video-embed" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                Sumber Video
            </h2>

            <div class="space-y-3">
                <x-form-input
                    name="embed_url"
                    type="url"
                    label="URL Video YouTube / Vimeo / Instagram"
                    :value="$initialEmbedUrl"
                    x-model="embedUrl"
                    placeholder="https://www.youtube.com/watch?v=..."
                    maxlength="500"
                    hint="Opsional jika mengunggah file MP4/WebM di bawah."
                    :required="false"
                />

                <div x-show="embedInfo.state === 'valid'" x-cloak class="rounded-[16px] border border-teal/28 bg-teal-soft/65 p-4 space-y-2.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]" aria-live="polite">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-teal-dark">
                            <span class="h-1.5 w-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                            URL valid (<span x-text="embedInfo.providerLabel"></span>)
                        </span>

                        <div class="flex items-center gap-2">
                            <template x-if="embedInfo.provider === 'instagram' && embedInfo.externalUrl">
                                <a
                                    :href="embedInfo.externalUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-[12.5px] font-medium text-navy-900 underline underline-offset-2"
                                >
                                    Buka Instagram
                                </a>
                            </template>

                            <button
                                type="button"
                                @click="previewPlaying ? stopPreview() : playPreview()"
                                class="text-[12.5px] font-medium text-navy-900 underline underline-offset-2 cursor-pointer"
                            >
                                <span x-text="previewPlaying ? 'Tutup Pratinjau' : 'Pratinjau Embed'"></span>
                            </button>
                        </div>
                    </div>

                    <code class="block text-[11.5px] text-navy-900 bg-white border border-navy-900/10 rounded-lg px-2.5 py-1.5 break-all" x-text="embedInfo.embedUrl"></code>

                    <template x-if="previewPlaying && embedInfo.embedUrl && embedInfo.provider !== 'instagram'">
                        <div class="aspect-video-stage w-full rounded-lg overflow-hidden border border-navy-900/10 bg-slate-950">
                            <iframe
                                :src="embedInfo.embedUrl"
                                title="Pratinjau pemutar video"
                                class="h-full w-full"
                                loading="lazy"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                            ></iframe>
                        </div>
                    </template>

                    <div x-show="previewPlaying && embedInfo.provider === 'instagram'" x-cloak class="rounded-lg bg-slate-950 p-4 space-y-2.5">
                        <div x-ref="instagramPreviewHost" class="mx-auto w-full max-w-[350px] rounded-lg overflow-hidden bg-white"></div>
                        <p class="text-[12px] text-white/75 text-center">
                            Jika embed Instagram dibatasi, unggah file MP4/WebM di bawah.
                        </p>
                    </div>
                </div>

                <div x-show="embedInfo.state === 'invalid'" x-cloak role="alert" class="rounded-[14px] border border-red-200/85 bg-red-50/75 px-3.5 py-2.5 text-[12.5px] font-medium text-danger">
                    URL harus berasal dari YouTube, Vimeo, atau Instagram.
                </div>
            </div>

            {{-- File Video Lokal --}}
            <div
                class="space-y-3"
                x-data="editorialVideoFileField(@js([
                    'initialUrl' => $existingVideoFileUrl,
                    'maxUploadKb' => $maxVideoUploadKb ?? 30720,
                    'removeChecked' => $initialRemoveVideoFile,
                ]))"
                x-effect="$dispatch('video-local', activeVideoUrl !== '')"
            >
                <div class="admin-upload-zone p-4">
                    <label for="video_file" class="block text-[13.5px] font-medium text-navy-950 mb-2 cursor-pointer">
                        {{ $existingVideoFileUrl !== '' ? 'Ganti File Video Lokal (MP4/WebM)' : 'File Video Lokal (MP4/WebM)' }}
                    </label>

                    <input
                        x-ref="videoFileInput"
                        id="video_file"
                        name="video_file"
                        type="file"
                        accept=".mp4,.webm,video/mp4,video/webm"
                        @change="onFileChange($event)"
                        @if ($errors->has('video_file')) aria-invalid="true" aria-describedby="video-file-hint video-file-error" @else aria-describedby="video-file-hint" @endif
                        class="block w-full text-[13px] text-slate-700 file:mr-3 file:min-h-[34px] file:rounded-full file:border file:border-white/90 file:bg-white/85 file:px-3.5 file:py-1 file:text-[12.5px] file:font-medium file:text-navy-900 file:shadow-[0_0_0_1px_rgba(15,36,62,0.08)] hover:file:bg-white file:cursor-pointer cursor-pointer"
                    >

                    <p id="video-file-hint" class="mt-2 text-[12px] text-slate-500">
                        MP4 atau WebM (maks. {{ $maxVideoMb }} MB).
                    </p>
                </div>

                <div x-show="fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-teal-dark">
                    <span class="truncate">
                        Dipilih: <strong x-text="fileName"></strong> (<span x-text="fileSizeText"></span>)
                    </span>
                    <button
                        type="button"
                        @click="clearSelection()"
                        class="text-[12.5px] font-medium text-navy-900 underline underline-offset-2 hover:text-danger cursor-pointer"
                    >
                        Batalkan
                    </button>
                </div>

                <template x-if="activeVideoUrl !== ''">
                    <div class="rounded-[14px] overflow-hidden border border-navy-900/10 bg-slate-950 p-2">
                        <video
                            :src="activeVideoUrl"
                            controls
                            playsinline
                            preload="metadata"
                            class="mx-auto max-h-[320px] w-full object-contain bg-black rounded"
                        ></video>
                    </div>
                </template>

                @if ($isEdit && $existingVideoFileUrl !== '')
                    <input type="hidden" name="remove_video_file" value="0">
                    <label for="remove_video_file" class="inline-flex items-center gap-2 text-[12.5px] font-medium text-danger cursor-pointer">
                        <input
                            id="remove_video_file"
                            name="remove_video_file"
                            type="checkbox"
                            value="1"
                            x-model="markedForRemoval"
                            @checked($initialRemoveVideoFile)
                            class="h-4 w-4 rounded border-red-300 text-danger focus:ring-danger/30 cursor-pointer"
                        >
                        <span>Hapus file video lokal saat disimpan</span>
                    </label>
                @endif

                <p x-show="clientError !== ''" x-cloak role="alert" class="text-[13px] font-medium text-danger" x-text="clientError"></p>

                @error('video_file')
                    <p id="video-file-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                        {{ $message }}
                    </p>
                @enderror
            </div>
        </section>

        {{-- Bagian 3: Thumbnail --}}
        <section
            aria-labelledby="heading-video-thumbnail"
            class="pt-5 border-t border-navy-900/[0.07] space-y-3"
            x-data="editorialImageField(@js([
                'initialUrl' => $existingCustomThumbUrl,
                'maxUploadKb' => $maxUploadKb ?? 20480,
                'removeChecked' => $initialRemoveThumbnail,
            ]))"
            x-effect="$dispatch('video-thumb', activePreviewUrl)"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="heading-video-thumbnail" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                    Thumbnail <span class="text-slate-400 font-normal">(Opsional)</span>
                </h2>
                <span
                    x-show="activePreviewUrl !== '' && aspectLabel !== ''"
                    x-cloak
                    class="text-[11.5px] text-slate-500 tabular-nums"
                    x-text="aspectLabel"
                ></span>
            </div>

            <div class="admin-upload-zone p-4">
                <label for="thumbnail" class="block text-[13.5px] font-medium text-navy-950 mb-2 cursor-pointer">
                    {{ $existingCustomThumbUrl !== '' ? 'Ganti gambar (opsional)' : 'Pilih gambar' }}
                </label>

                <input
                    x-ref="fileInput"
                    id="thumbnail"
                    name="thumbnail"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.heic,.heif,image/jpeg,image/png,image/webp,image/heic,image/heif"
                    @change="onFileChange($event)"
                    :disabled="converting"
                    @if ($errors->has('thumbnail')) aria-invalid="true" aria-describedby="video-thumb-hint video-thumb-error" @else aria-describedby="video-thumb-hint" @endif
                    class="block w-full text-[13px] text-slate-700 file:mr-3 file:min-h-[34px] file:rounded-full file:border file:border-white/90 file:bg-white/85 file:px-3.5 file:py-1 file:text-[12.5px] file:font-medium file:text-navy-900 file:shadow-[0_0_0_1px_rgba(15,36,62,0.08)] hover:file:bg-white file:cursor-pointer cursor-pointer"
                >

                <p id="video-thumb-hint" class="mt-2 text-[12px] text-slate-500">
                    JPG, PNG, WebP, atau HEIC (maks. {{ $maxMb }} MB). Rasio ideal 9:16; YouTube memakai thumbnail otomatis jika kosong.
                </p>
            </div>

            <template x-if="activePreviewUrl !== ''">
                <img
                    class="hidden"
                    :src="activePreviewUrl"
                    @load="onPreviewLoad($event)"
                    decoding="async"
                    alt=""
                    aria-hidden="true"
                >
            </template>

            <div
                x-show="embedInfo.provider === 'instagram' && activePreviewUrl === ''"
                x-cloak
                class="rounded-[14px] border border-gold/35 bg-gold-soft/70 px-3.5 py-2.5 text-[12.5px] text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]"
            >
                Instagram tidak menyediakan thumbnail otomatis. Unggah poster atau tangkapan layar.
            </div>

            <div x-show="converting" x-cloak role="status" class="text-[13px] font-medium text-navy-900">
                Mengonversi foto HEIC (<strong x-text="fileName"></strong>)...
            </div>

            <div x-show="!converting && fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-teal-dark">
                <span class="truncate">
                    Dipilih: <strong x-text="fileName"></strong> (<span x-text="fileSizeText"></span>)
                </span>
                <button
                    type="button"
                    @click="clearSelection()"
                    class="text-[12.5px] font-medium text-navy-900 underline underline-offset-2 hover:text-danger cursor-pointer"
                >
                    Batalkan
                </button>
            </div>

            @if ($isEdit && $existingCustomThumbUrl !== '')
                <input type="hidden" name="remove_thumbnail" value="0">
                <label for="remove_thumbnail" class="inline-flex items-center gap-2 text-[12.5px] font-medium text-danger cursor-pointer">
                    <input
                        id="remove_thumbnail"
                        name="remove_thumbnail"
                        type="checkbox"
                        value="1"
                        x-model="markedForRemoval"
                        @checked($initialRemoveThumbnail)
                        class="h-4 w-4 rounded border-red-300 text-danger focus:ring-danger/30 cursor-pointer"
                    >
                    <span>Hapus thumbnail kustom saat disimpan</span>
                </label>
            @endif

            <p x-show="clientError !== ''" x-cloak role="alert" class="text-[13px] font-medium text-danger" x-text="clientError"></p>

            @error('thumbnail')
                <p id="video-thumb-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                    {{ $message }}
                </p>
            @enderror
        </section>

        {{-- Bagian 4: Publikasi --}}
        <section aria-labelledby="heading-video-publication" class="pt-5 border-t border-navy-900/[0.07] space-y-4">
            <h2 id="heading-video-publication" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                Publikasi
            </h2>

            <div
                :class="isFeatured ? 'border-gold/45 bg-gold-soft/75 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]' : 'border-navy-900/10 bg-white/55 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]'"
                class="rounded-[16px] border p-4 transition-colors duration-150"
            >
                <input type="hidden" name="is_featured" value="0">

                <label for="is_featured" class="flex items-start gap-3 cursor-pointer">
                    <input
                        id="is_featured"
                        name="is_featured"
                        type="checkbox"
                        value="1"
                        x-model="isFeatured"
                        @checked($initialFeatured)
                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-navy focus:ring-navy/30 cursor-pointer"
                    >
                    <span class="space-y-0.5">
                        <span class="block text-[13.5px] font-medium text-navy-950 leading-snug">
                            Tandai sebagai Video Unggulan
                        </span>
                        <span class="block text-[12.5px] text-slate-600 leading-relaxed">
                            Tampil utama di bagian atas Galeri Video.
                            @if ($currentFeatured)
                                <span class="text-gold-dark font-medium">
                                    Saat ini: "{{ $currentFeatured->title }}".
                                </span>
                            @endif
                        </span>
                    </span>
                </label>
            </div>

            <div class="max-w-xs">
                <x-form-select
                    name="status"
                    label="Status"
                    :options="[
                        PublishStatus::Draft->value => 'Draft',
                        PublishStatus::Published->value => 'Publik',
                    ]"
                    :selected="$initialStatus"
                    x-model="status"
                    :required="true"
                />
            </div>

            <div
                :class="needsClearanceWarning ? 'border-red-300/85 bg-red-50/75 shadow-[inset_0_1px_0_rgba(255,255,255,0.75)]' : (cleared ? 'border-teal/35 bg-teal-soft/70 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]' : 'border-navy-900/10 bg-white/55 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]')"
                class="rounded-[16px] border p-4 transition-colors duration-150"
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
                        @if ($errors->has('is_cleared_for_public')) aria-invalid="true" aria-describedby="clearance-error" @endif
                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-navy focus:ring-navy/30 cursor-pointer"
                    >
                    <span class="space-y-0.5">
                        <span class="block text-[13.5px] font-medium text-navy-950 leading-snug">
                            Izin publikasi sudah diverifikasi
                        </span>
                        <span class="block text-[12.5px] text-slate-600 leading-relaxed">
                            Konten bebas detail sensitif dan menjaga privasi WBP.
                        </span>
                    </span>
                </label>

                <p x-show="needsClearanceWarning" x-cloak role="alert" class="mt-2.5 pt-2.5 border-t border-red-200/80 text-[12.5px] font-medium text-danger">
                    Centang izin publikasi sebelum menyimpan dengan status Publik.
                </p>

                @error('is_cleared_for_public')
                    <p id="clearance-error" role="alert" class="mt-2.5 pt-2.5 border-t border-red-200/80 text-[12.5px] font-medium text-danger">
                        {{ $message }}
                    </p>
                @enderror
            </div>
        </section>

        {{-- Aksi Form --}}
        <div class="pt-4 border-t border-navy-900/[0.07] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
            <x-button variant="secondary" :href="route('admin.videos.index')">
                Batal
            </x-button>

            <x-button type="submit" variant="primary">
                {{ $submitLabel }}
            </x-button>
        </div>
    </div>

    {{-- Kolom Kanan: Pratinjau Kartu 9:16 (langsung terhubung ke state form tanpa event window per keystroke) --}}
    <aside
        aria-label="Pratinjau kartu"
        class="xl:col-span-4 xl:sticky xl:top-24"
    >
        <article class="admin-ig-preview">
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 border-b border-navy-900/[0.06] text-[12px]">
                <span class="font-medium text-navy-950 truncate" x-text="previewSourceText"></span>
                <span class="text-slate-500 tabular-nums shrink-0" x-show="sortOrder !== ''" x-text="'#' + sortOrder"></span>
            </div>

            <div class="relative aspect-[9/16] w-full flex items-center justify-center overflow-hidden" :class="activePreviewThumb !== '' ? 'bg-slate-900' : 'bg-slate-100'">
                <template x-if="activePreviewThumb !== ''">
                    <img
                        :src="activePreviewThumb"
                        alt="Pratinjau thumbnail"
                        width="360"
                        height="640"
                        decoding="async"
                        class="h-full w-full object-cover"
                    >
                </template>
                <template x-if="activePreviewThumb === ''">
                    <div class="p-6 text-center text-slate-400">
                        <svg class="mx-auto h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                        </svg>
                    </div>
                </template>
            </div>

            <div class="p-3.5 space-y-1.5">
                <p class="text-[14px] font-semibold text-navy-950 leading-snug line-clamp-2" x-show="source.trim() !== ''" x-text="source"></p>
                <p class="text-[14px] text-slate-400" x-show="source.trim() === ''">Tanpa judul</p>

                <p class="text-[12px] text-slate-500 truncate" x-show="previewMetaLine !== ''" x-text="previewMetaLine"></p>

                <p class="text-[12.5px] text-slate-600 leading-relaxed line-clamp-2" x-show="synopsis.trim() !== ''" x-text="synopsis"></p>

                <div class="flex items-center justify-between gap-2 text-[11.5px] text-slate-500 pt-2 border-t border-navy-900/[0.06]">
                    <span x-text="formattedVideoDate || 'Tanggal otomatis'"></span>
                    <span x-text="status === 'published' ? (cleared ? 'Publik' : 'Belum izin') : 'Draft'"></span>
                </div>
            </div>
        </article>
    </aside>
</form>

@push('scripts')
    @vite('resources/js/admin-media-forms.js')
@endpush
