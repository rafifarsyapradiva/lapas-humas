@php
    use App\Enums\PublishStatus;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $isEdit = isset($video) && $video !== null;
    $initialTitle = (string) old('title', $isEdit ? $video->title : '');
    $initialSlug = (string) old('slug', $isEdit ? $video->slug : '');
    $initialCategoryLabel = (string) old('category_label', $isEdit ? ($video->category_label ?? '') : '');
    $initialEmbedUrl = (string) old('embed_url', $isEdit ? ($video->embed_url ?? '') : '');
    $initialDuration = (string) old('duration', $isEdit ? ($video->duration ?? '') : '');
    $initialCreatorRole = (string) old('creator_role', $isEdit ? ($video->creator_role ?? '') : '');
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

    $maxMb = (int) round(($maxUploadKb ?? 10240) / 1024);
    $maxVideoMb = (int) round(($maxVideoUploadKb ?? 30720) / 1024);
@endphp

@if ($errors->any())
    <x-alert type="error" class="rounded-[18px] backdrop-blur-md">
        Penyimpanan video belum berhasil. Periksa kembali kolom yang ditandai sebelum menyimpan.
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
        'isFeatured' => $initialFeatured,
        'status' => $initialStatus,
        'cleared' => $initialCleared,
    ]))"
    class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Kolom Kiri: Form Utama Liquid Glass --}}
    <div
        class="xl:col-span-8 admin-lg-card p-5 sm:p-7 space-y-6"
        x-data="{
            categoryLabel: @js($initialCategoryLabel),
            duration: @js($initialDuration),
            creatorRole: @js($initialCreatorRole),
            synopsis: @js($initialSynopsis),
            sortOrder: @js($initialSortOrder),
            thumbPreviewUrl: @js($existingCustomThumbUrl),
            hasLocalFile: @js($existingVideoFileUrl !== ''),
        }"
        x-effect="$dispatch('video-sync', {
            title: source,
            categoryLabel,
            duration,
            creatorRole,
            synopsis,
            sortOrder,
            thumbPreviewUrl,
            fallbackThumbUrl: embedInfo.fallbackThumbnailUrl,
            providerLabel: embedInfo.providerLabel || (hasLocalFile ? 'Video Lokal' : ''),
            hasLocalFile,
            isFeatured,
            status,
            cleared,
        })"
        @video-thumb.window="thumbPreviewUrl = $event.detail"
        @video-local.window="hasLocalFile = Boolean($event.detail)"
    >
        {{-- Bagian 1: Informasi Video --}}
        <section aria-labelledby="heading-video-metadata" class="space-y-4">
            <h2 id="heading-video-metadata" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                Informasi Video
            </h2>

            <x-form-input
                name="title"
                label="Judul Video"
                :value="$initialTitle"
                x-model="source"
                @input="onSourceInput()"
                placeholder="Contoh: Profil Pembinaan Kemandirian Lapas Perempuan Semarang"
                maxlength="200"
                :required="true"
            />

            <div class="space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="slug" class="block text-[14px] font-medium text-ink-900">
                        Slug Video
                    </label>
                    <button
                        type="button"
                        @click="regenerate()"
                        class="text-[12.5px] font-medium text-navy-700 hover:text-navy-950 underline underline-offset-2 cursor-pointer"
                    >
                        Buat otomatis dari judul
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

                <p id="slug-hint" class="text-[12px] text-slate-600 leading-snug">
                    Kosongkan agar dibuat otomatis dari judul.
                </p>

                @error('slug')
                    <p id="slug-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-form-input
                        name="category_label"
                        label="Kategori"
                        :value="$initialCategoryLabel"
                        x-model="categoryLabel"
                        list="video-category-suggestions"
                        placeholder="Dokumenter / Profil"
                        maxlength="80"
                    />
                    <datalist id="video-category-suggestions">
                        @foreach ($categorySuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <x-form-input
                    name="duration"
                    label="Durasi"
                    :value="$initialDuration"
                    x-model="duration"
                    placeholder="04:32"
                    maxlength="20"
                    hint="Format MM:SS atau JJ:MM:DD."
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

            <x-form-input
                name="creator_role"
                label="Peran Kreator"
                :value="$initialCreatorRole"
                x-model="creatorRole"
                placeholder="Contoh: Videografer · Editor · Colorist"
                maxlength="150"
                hint="Opsional — ditampilkan sebagai kredit pada kartu video."
            />

            <x-form-textarea
                name="synopsis"
                label="Sinopsis Singkat"
                :value="$initialSynopsis"
                x-model="synopsis"
                :rows="3"
                maxlength="5000"
                placeholder="Ringkasan singkat isi video atau pesan utama..."
            />
        </section>

        {{-- Bagian 2: Sumber Video & File Lokal --}}
        <section aria-labelledby="heading-video-embed" class="pt-5 border-t admin-lg-divider space-y-4">
            <h2 id="heading-video-embed" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                Sumber Video &amp; File Lokal
            </h2>

            <div class="space-y-3">
                <x-form-input
                    name="embed_url"
                    type="url"
                    label="URL Video YouTube / Vimeo / Instagram"
                    :value="$initialEmbedUrl"
                    x-model="embedUrl"
                    placeholder="https://www.youtube.com/watch?v=... atau https://www.instagram.com/reel/..."
                    maxlength="500"
                    hint="Opsional jika mengunggah file MP4/WebM lokal di bawah."
                    :required="false"
                />

                {{-- Status & Pratinjau URL Embed Ternormalisasi --}}
                <div x-show="embedInfo.state === 'valid'" x-cloak class="rounded-[16px] border border-teal/25 bg-teal-soft/65 backdrop-blur-md p-4 space-y-3 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]" aria-live="polite">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[12.5px] font-semibold text-teal-dark">
                            <span class="h-1.5 w-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>URL valid (<span x-text="embedInfo.providerLabel"></span>)</span>
                        </span>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="embedInfo.provider === 'instagram' && embedInfo.externalUrl">
                                <a
                                    :href="embedInfo.externalUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="admin-lg-action min-h-[30px]"
                                >
                                    <span>Buka Instagram</span>
                                    <svg class="h-3 w-3 ml-1 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                    </svg>
                                </a>
                            </template>

                            <button
                                type="button"
                                @click="previewPlaying ? stopPreview() : playPreview()"
                                class="admin-lg-action min-h-[30px]"
                            >
                                <span x-text="previewPlaying ? 'Tutup Pratinjau' : 'Pratinjau Embed'"></span>
                            </button>
                        </div>
                    </div>

                    <code class="block text-[11.5px] text-navy-900 bg-white/80 border border-white/80 rounded-[10px] px-3 py-1.5 break-all shadow-[inset_0_1px_0_rgba(255,255,255,0.95)]" x-text="embedInfo.embedUrl"></code>

                    {{-- Facade Iframe Preview --}}
                    <template x-if="previewPlaying && embedInfo.embedUrl && embedInfo.provider !== 'instagram'">
                        <div class="aspect-video-stage w-full rounded-[12px] overflow-hidden border border-white/40 bg-slate-950 shadow-lg">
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

                    <div x-show="previewPlaying && embedInfo.provider === 'instagram'" x-cloak class="rounded-[12px] bg-slate-950 p-4 space-y-3">
                        <div x-ref="instagramPreviewHost" class="mx-auto w-full max-w-[350px] rounded-[8px] overflow-hidden bg-white shadow-lg"></div>
                        <p class="text-[12px] text-white/75 text-center">
                            Jika embed Instagram dibatasi, unggah file MP4/WebM di bawah.
                        </p>
                    </div>
                </div>

                <div x-show="embedInfo.state === 'invalid'" x-cloak role="alert" class="rounded-[12px] border border-red-200/80 bg-red-50/80 backdrop-blur-md px-3.5 py-2.5 text-[12.5px] font-medium text-danger">
                    URL harus berasal dari domain resmi YouTube, Vimeo, atau Instagram.
                </div>
            </div>

            {{-- File Video Lokal MP4/WebM --}}
            <div
                class="space-y-3"
                x-data="editorialVideoFileField(@js([
                    'initialUrl' => $existingVideoFileUrl,
                    'maxUploadKb' => $maxVideoUploadKb ?? 30720,
                    'removeChecked' => $initialRemoveVideoFile,
                ]))"
                x-effect="$dispatch('video-local', activeVideoUrl !== '')"
            >
                <div class="admin-lg-upload p-4">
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
                        class="block w-full text-[13px] text-slate-700 file:mr-3 file:min-h-[34px] file:rounded-full file:border file:border-white/90 file:bg-white/85 file:px-3.5 file:py-1 file:text-[12.5px] file:font-medium file:text-navy-900 file:shadow-[0_2px_6px_-2px_rgba(15,36,62,0.16)] hover:file:bg-white file:cursor-pointer cursor-pointer"
                    >

                    <p id="video-file-hint" class="mt-2 text-[12px] text-slate-600">
                        MP4 atau WebM (maks. {{ $maxVideoMb }} MB). Mendukung rasio 9:16, 4:5, 1:1, dan 16:9.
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
                    <div class="rounded-[14px] overflow-hidden border border-white/50 bg-slate-950 p-2 shadow-[0_12px_28px_-16px_rgba(10,25,43,0.45)]">
                        <video
                            :src="activeVideoUrl"
                            controls
                            playsinline
                            preload="metadata"
                            class="mx-auto max-h-[320px] w-full object-contain bg-black rounded-[10px]"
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

        {{-- Bagian 3: Thumbnail Kustom (Opsional) --}}
        <section
            aria-labelledby="heading-video-thumbnail"
            class="pt-5 border-t admin-lg-divider space-y-3"
            x-data="editorialImageField(@js([
                'initialUrl' => $existingCustomThumbUrl,
                'maxUploadKb' => $maxUploadKb ?? 10240,
                'removeChecked' => $initialRemoveThumbnail,
            ]))"
            x-effect="$dispatch('video-thumb', activePreviewUrl)"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="heading-video-thumbnail" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                    Thumbnail Kustom <span class="text-slate-500 font-normal">(Opsional)</span>
                </h2>
                <span
                    x-show="activePreviewUrl !== '' && aspectLabel !== ''"
                    x-cloak
                    class="text-[11px] font-medium text-navy-900 bg-white/75 ring-1 ring-inset ring-navy-900/[0.08] rounded-full px-2.5 py-0.5 tabular-nums shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]"
                    x-text="aspectLabel"
                ></span>
            </div>

            <div class="admin-lg-upload p-4">
                <label for="thumbnail" class="block text-[13.5px] font-medium text-navy-950 mb-2 cursor-pointer">
                    {{ $existingCustomThumbUrl !== '' ? 'Ganti Thumbnail Kustom' : 'Pilih Gambar Thumbnail' }}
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
                    class="block w-full text-[13px] text-slate-700 file:mr-3 file:min-h-[34px] file:rounded-full file:border file:border-white/90 file:bg-white/85 file:px-3.5 file:py-1 file:text-[12.5px] file:font-medium file:text-navy-900 file:shadow-[0_2px_6px_-2px_rgba(15,36,62,0.16)] hover:file:bg-white file:cursor-pointer cursor-pointer"
                >

                <p id="video-thumb-hint" class="mt-2 text-[12px] text-slate-600">
                    JPG, PNG, WebP, atau HEIC (maks. {{ $maxMb }} MB). YouTube otomatis memakai thumbnail bawaan jika dikosongkan.
                </p>
            </div>

            {{-- Hidden img probe so aspectLabel stays accurate --}}
            <img
                x-show="false"
                :src="activePreviewUrl"
                @load="onPreviewLoad($event)"
                alt=""
                aria-hidden="true"
            >

            <div
                x-show="embedInfo.provider === 'instagram' && activePreviewUrl === ''"
                x-cloak
                class="rounded-[12px] border border-gold/35 bg-gold-soft/75 backdrop-blur-md px-3.5 py-2.5 text-[12.5px] text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]"
            >
                Instagram tidak menyediakan thumbnail otomatis. Unggah poster atau tangkapan layar video.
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

        {{-- Bagian 4: Publikasi & Video Unggulan --}}
        <section aria-labelledby="heading-video-publication" class="pt-5 border-t admin-lg-divider space-y-4">
            <h2 id="heading-video-publication" class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                Publikasi
            </h2>

            {{-- Toggle Video Unggulan --}}
            <div
                :class="isFeatured ? 'border-gold/50 bg-gold-soft/75 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]' : 'admin-lg-inset'"
                class="rounded-[14px] border p-4 transition-colors duration-150"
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
                            Tampil utama di bagian atas Galeri Video publik.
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

            {{-- Kotak Checklist Izin Publikasi Wajib (FR-13) --}}
            <div
                :class="needsClearanceWarning ? 'border-red-300/80 bg-red-50/80' : (cleared ? 'border-teal/35 bg-teal-soft/70' : 'admin-lg-inset')"
                class="rounded-[14px] border p-4 transition-colors duration-150 shadow-[inset_0_1px_0_rgba(255,255,255,0.85)]"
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
                            Video bebas detail keamanan sensitif dan tidak melanggar privasi WBP.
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
        <div class="pt-4 border-t admin-lg-divider flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
            <a href="{{ route('admin.videos.index') }}" class="admin-lg-btn-glass min-h-[42px] px-5 text-[14px]">
                Batal
            </a>

            <button type="submit" class="admin-lg-btn-primary min-h-[42px] px-6 text-[14px]">
                {{ $submitLabel }}
            </button>
        </div>
    </div>

    {{-- Kolom Kanan: Pratinjau Kartu Video Liquid Glass 16:9 --}}
    <aside
        aria-label="Pratinjau kartu video"
        class="xl:col-span-4 xl:sticky xl:top-24"
        x-data="{
            title: @js($initialTitle),
            categoryLabel: @js($initialCategoryLabel),
            duration: @js($initialDuration),
            creatorRole: @js($initialCreatorRole),
            synopsis: @js($initialSynopsis),
            sortOrder: @js($initialSortOrder),
            thumbPreviewUrl: @js($existingCustomThumbUrl),
            fallbackThumbUrl: '',
            providerLabel: '',
            hasLocalFile: @js($existingVideoFileUrl !== ''),
            isFeatured: @js($initialFeatured),
            status: @js($initialStatus),
            cleared: @js($initialCleared),
            get activeThumb() {
                return this.thumbPreviewUrl || this.fallbackThumbUrl || '';
            },
        }"
        @video-sync.window="
            title = $event.detail.title;
            categoryLabel = $event.detail.categoryLabel;
            duration = $event.detail.duration;
            creatorRole = $event.detail.creatorRole;
            synopsis = $event.detail.synopsis;
            sortOrder = $event.detail.sortOrder;
            thumbPreviewUrl = $event.detail.thumbPreviewUrl;
            fallbackThumbUrl = $event.detail.fallbackThumbUrl;
            providerLabel = $event.detail.providerLabel;
            hasLocalFile = $event.detail.hasLocalFile;
            isFeatured = $event.detail.isFeatured;
            status = $event.detail.status;
            cleared = $event.detail.cleared;
        "
    >
        <article class="admin-lg-media-card">
            <div class="px-4 py-3 flex items-center justify-between gap-2 border-b admin-lg-divider">
                <span class="text-[12px] font-semibold text-navy-950">
                    Pratinjau Kartu
                </span>
                <span
                    class="inline-flex items-center rounded-full bg-white/75 ring-1 ring-inset ring-navy-900/[0.08] px-2.5 py-0.5 text-[11px] font-medium text-navy-900 shadow-[inset_0_1px_0_rgba(255,255,255,0.9)]"
                    x-text="providerLabel || 'Belum ada sumber'"
                ></span>
            </div>

            <div class="relative aspect-video-stage w-full flex items-center justify-center overflow-hidden" :class="activeThumb !== '' ? 'bg-slate-950' : 'bg-white/45'">
                <template x-if="activeThumb !== ''">
                    <img
                        :src="activeThumb"
                        alt="Pratinjau thumbnail video"
                        class="h-full w-full object-contain"
                    >
                </template>
                <template x-if="activeThumb === ''">
                    <div class="p-6 text-center text-slate-400">
                        <svg class="mx-auto h-8 w-8 mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                        </svg>
                        <span class="block text-[11.5px]">Belum ada thumbnail</span>
                    </div>
                </template>

                {{-- Liquid Glass Play Lens Overlay --}}
                <span class="pointer-events-none absolute inset-0 flex items-center justify-center" x-show="activeThumb !== ''" x-cloak>
                    <span class="liquid-glass-play inline-flex h-12 w-12 items-center justify-center rounded-full">
                        <svg class="h-4.5 w-4.5 ml-0.5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M8 5.5v13l11-6.5L8 5.5z"/>
                        </svg>
                    </span>
                </span>

                <span
                    x-show="isFeatured"
                    x-cloak
                    class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 rounded-full bg-gold-soft/90 px-2.5 py-0.5 text-[11px] font-semibold text-gold-dark ring-1 ring-inset ring-white/70 shadow-sm backdrop-blur-md"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                    Unggulan
                </span>

                <span
                    x-show="sortOrder !== ''"
                    x-cloak
                    class="liquid-glass-capsule absolute top-2.5 right-2.5 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold text-white tabular-nums"
                    x-text="'#' + sortOrder"
                ></span>

                <span
                    x-show="duration.trim() !== ''"
                    x-cloak
                    class="liquid-glass-capsule absolute bottom-2.5 right-2.5 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold text-white tabular-nums"
                    x-text="duration"
                ></span>
            </div>

            <div class="p-4 space-y-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span
                        x-show="categoryLabel.trim() !== ''"
                        x-cloak
                        class="inline-flex items-center rounded-full bg-white/75 ring-1 ring-inset ring-navy-900/[0.08] px-2.5 py-0.5 text-[11px] font-medium text-slate-700"
                        x-text="categoryLabel"
                    ></span>
                    <span
                        x-show="hasLocalFile && providerLabel !== 'Video Lokal'"
                        x-cloak
                        class="inline-flex items-center rounded-full bg-teal-soft/90 ring-1 ring-inset ring-teal/20 px-2 py-0.5 text-[11px] font-medium text-teal-dark"
                    >
                        MP4 Lokal
                    </span>
                </div>

                <h3
                    class="text-[14px] font-semibold text-navy-950 leading-snug line-clamp-2"
                    x-show="title.trim() !== ''"
                    x-text="title"
                ></h3>
                <p
                    class="text-[14px] font-medium text-slate-400"
                    x-show="title.trim() === ''"
                >
                    Judul video akan tampil di sini
                </p>

                <p
                    class="text-[12px] text-slate-600 truncate"
                    x-show="creatorRole.trim() !== ''"
                    x-text="creatorRole"
                ></p>

                <p
                    class="text-[12.5px] text-slate-600 leading-relaxed line-clamp-2"
                    x-show="synopsis.trim() !== ''"
                    x-text="synopsis"
                ></p>

                <div class="flex items-center justify-between gap-2 text-[11.5px] pt-2.5 border-t admin-lg-divider">
                    <span class="text-slate-500">Status</span>
                    <span
                        class="font-semibold"
                        :class="status === 'published' ? (cleared ? 'text-emerald-700' : 'text-red-700') : 'text-amber-700'"
                        x-text="status === 'published' ? (cleared ? 'Publik · Izin OK' : 'Belum izin tayang') : 'Draft'"
                    ></span>
                </div>
            </div>
        </article>
    </aside>
</form>

@push('scripts')
    @vite('resources/js/admin-media-forms.js')
@endpush
