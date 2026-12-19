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
    <x-alert type="error" class="mb-6">
        Penyimpanan video belum berhasil. Mohon periksa pesan validasi pada kolom yang ditandai di bawah ini.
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
    class="space-y-8"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Bagian 1: Informasi Metadata Video --}}
    <section aria-labelledby="heading-video-metadata" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-video-metadata" class="font-editorial text-xl font-medium text-navy-900">
                Informasi Video Karya
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Lengkapi judul, kategori jenis video, durasi, peran kreator, dan sinopsis singkat agar pengunjung memahami konteks karya audio-visual.
            </p>
        </div>

        <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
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
                        class="text-[13px] font-medium text-navy-700 hover:text-navy-900 underline underline-offset-2 cursor-pointer"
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
                    class="editorial-field font-mono px-3.5 py-2.5 text-[14px] placeholder:text-ink-muted/70"
                >

                <p id="slug-hint" class="text-[13px] text-ink-muted leading-snug">
                    Kosongkan agar dibuat otomatis secara unik dari judul video.
                </p>

                @error('slug')
                    <p id="slug-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-danger leading-snug">
                        <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div>
                    <x-form-input
                        name="category_label"
                        label="Kategori Label"
                        :value="$initialCategoryLabel"
                        list="video-category-suggestions"
                        placeholder="Dokumenter / Profil"
                        maxlength="80"
                        hint="Pilih saran atau ketik kategori sendiri."
                    />
                    <datalist id="video-category-suggestions">
                        @foreach ($categorySuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <x-form-input
                    name="duration"
                    label="Durasi Video"
                    :value="$initialDuration"
                    placeholder="04:32"
                    maxlength="20"
                    hint="Format MM:SS atau JJ:MM:DD."
                />

                <x-form-input
                    name="sort_order"
                    type="number"
                    label="Urutan Tampil"
                    :value="$initialSortOrder"
                    min="0"
                    max="99999"
                    hint="Angka kecil tampil lebih awal."
                    :required="true"
                />
            </div>

            <x-form-input
                name="creator_role"
                label="Peran Kreator"
                :value="$initialCreatorRole"
                placeholder="Contoh: Videografer · Editor · Colorist"
                maxlength="150"
                hint="Opsional — ditampilkan sebagai kredit pada kartu video & Video Unggulan."
            />

            <x-form-textarea
                name="synopsis"
                label="Sinopsis Singkat"
                :value="$initialSynopsis"
                :rows="4"
                maxlength="5000"
                placeholder="Ringkasan singkat isi video, lokasi pengambilan gambar, atau pesan utama..."
                hint="Ditampilkan pada bagian Video Unggulan dan detail pemutar video."
            />
        </div>
    </section>

    {{-- Bagian 2: Sumber URL Video & Pratinjau Embed Whitelist --}}
    <section aria-labelledby="heading-video-embed" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-video-embed" class="font-editorial text-xl font-medium text-navy-900">
                Sumber Video &amp; File Lokal
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Tempel tautan dari <strong>YouTube</strong>, <strong>Vimeo</strong>, atau <strong>Instagram</strong> (<code class="font-mono text-[12px]">/reel/...</code>, <code class="font-mono text-[12px]">/p/...</code>, <code class="font-mono text-[12px]">/tv/...</code>), <strong>dan/atau</strong> unggah file video <strong>MP4/WebM</strong> lokal. Untuk Reels Instagram, unggah file MP4-nya agar video <strong>100% langsung bisa diputar</strong> di website tanpa terhalang kebijakan embed Meta.
            </p>
        </div>

        <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
            <div class="space-y-4">
                <x-form-input
                    name="embed_url"
                    type="url"
                    label="URL Video YouTube / Vimeo / Instagram (Opsional jika unggah MP4/WebM)"
                    :value="$initialEmbedUrl"
                    x-model="embedUrl"
                    placeholder="https://www.youtube.com/watch?v=..., https://vimeo.com/..., atau https://www.instagram.com/reel/..."
                    maxlength="500"
                    :required="false"
                />

                {{-- Status & Pratinjau URL Embed Ternormalisasi --}}
                <div x-show="embedInfo.state === 'valid'" x-cloak class="rounded-md border border-teal-border bg-teal-soft/55 p-4 space-y-3" aria-live="polite">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-teal-dark">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Whitelist Terverifikasi (<span x-text="embedInfo.providerLabel"></span>)</span>
                        </span>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="embedInfo.provider === 'instagram' && embedInfo.externalUrl">
                                <a
                                    :href="embedInfo.externalUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 min-h-[36px] px-3 rounded-md border border-hairline bg-surface text-[13px] font-medium text-navy-900 hover:bg-warm-stone transition-colors duration-150"
                                >
                                    <span>Buka di Instagram</span>
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/>
                                    </svg>
                                </a>
                            </template>

                            <button
                                type="button"
                                @click="previewPlaying ? stopPreview() : playPreview()"
                                class="inline-flex items-center gap-1.5 min-h-[36px] px-3 rounded-md border border-navy-100 bg-surface text-[13px] font-medium text-navy-900 hover:bg-navy-50 transition-colors duration-150 cursor-pointer"
                            >
                                <span x-text="previewPlaying ? 'Tutup Pratinjau Embed' : 'Pratinjau Embed'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="text-[12px] text-ink-700">
                        <span class="block text-ink-muted mb-1">URL Embed Bersih yang Disimpan:</span>
                        <code class="block font-mono text-[12px] text-navy-900 bg-surface border border-hairline rounded px-2.5 py-1.5 break-all" x-text="embedInfo.embedUrl"></code>
                    </div>

                    {{-- Facade Iframe Preview (hanya dimuat saat admin mengklik Pratinjau Embed) --}}
                    <template x-if="previewPlaying && embedInfo.embedUrl && embedInfo.provider !== 'instagram'">
                        <div class="aspect-video-stage w-full rounded-md overflow-hidden border border-hairline bg-navy-950">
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

                    <div x-show="previewPlaying && embedInfo.provider === 'instagram'" x-cloak class="rounded-md bg-navy-950 p-4 space-y-3">
                        <div x-ref="instagramPreviewHost" class="mx-auto w-full max-w-[350px] rounded-md overflow-hidden bg-white shadow-lg"></div>
                        <p class="text-[12px] text-white/75 text-center">
                            Pratinjau menggunakan <code>embed.js</code> resmi Instagram. Jika Meta membatasi pemutaran inline, unggah file <strong>MP4/WebM</strong> di bawah agar video selalu bisa diputar langsung di website.
                        </p>
                    </div>
                </div>

                <div x-show="embedInfo.state === 'invalid'" x-cloak role="alert" class="rounded-md border border-danger-border bg-danger-soft/65 p-3.5 text-[13px] font-medium text-danger">
                    URL ini belum memenuhi whitelist YouTube / Vimeo / Instagram. Pastikan tautan berasal dari domain resmi YouTube, Vimeo, atau unggahan/Reels Instagram tanpa skrip atau karakter ilegal.
                </div>
            </div>

            {{-- Sub-bagian: Unggah File Video Lokal MP4/WebM (Opsional, 100% pasti diputar di web) --}}
            <div
                class="pt-5 border-t border-hairline space-y-3.5"
                x-data="editorialVideoFileField(@js([
                    'initialUrl' => $existingVideoFileUrl,
                    'maxUploadKb' => $maxVideoUploadKb ?? 30720,
                    'removeChecked' => $initialRemoveVideoFile,
                ]))"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="video_file" class="block text-[14px] font-medium text-ink-900">
                        {{ $existingVideoFileUrl !== '' ? 'Ganti File Video Lokal MP4 / WebM (Opsional)' : 'Unggah File Video Lokal MP4 / WebM (Disarankan untuk Instagram Reels)' }}
                    </label>
                    <span class="inline-flex items-center rounded-full border border-teal-border bg-teal-soft px-2.5 py-0.5 text-[11px] font-medium text-teal-dark">
                        Putar Langsung di Web
                    </span>
                </div>

                <input
                    x-ref="videoFileInput"
                    id="video_file"
                    name="video_file"
                    type="file"
                    accept=".mp4,.webm,video/mp4,video/webm"
                    @change="onFileChange($event)"
                    @if ($errors->has('video_file')) aria-invalid="true" aria-describedby="video-file-hint video-file-error" @else aria-describedby="video-file-hint" @endif
                    class="block w-full text-[14px] text-ink-700 file:mr-3 file:min-h-[44px] file:rounded-md file:border file:border-hairline file:bg-warm-stone file:px-4 file:py-2 file:text-[14px] file:font-medium file:text-navy-900 hover:file:bg-[#EAE6DD] file:cursor-pointer cursor-pointer rounded-md border border-hairline bg-surface p-1.5"
                >

                <p id="video-file-hint" class="text-[13px] text-ink-muted leading-snug">
                    Format MP4 atau WebM (maks. {{ $maxVideoMb }} MB). Jika diisi, pengunjung dapat langsung memutar video di landing page &amp; galeri dalam rasio aslinya (9:16, 4:5, 1:1, 16:9) tanpa terhalang overlay Instagram, sembari tetap menyediakan tombol "Buka Langsung di Instagram".
                </p>

                <div x-show="fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-teal-border bg-teal-soft/60 px-3 py-2 text-[13px] text-teal-dark">
                    <span class="truncate">
                        Berkas video dipilih: <strong x-text="fileName"></strong> (<span x-text="fileSizeText"></span>)
                    </span>
                    <button
                        type="button"
                        @click="clearSelection()"
                        class="text-[13px] font-medium text-navy-900 underline underline-offset-2 hover:text-danger cursor-pointer"
                    >
                        Batalkan pilihan
                    </button>
                </div>

                <template x-if="activeVideoUrl !== ''">
                    <div class="rounded-md overflow-hidden border border-hairline bg-black p-2">
                        <video
                            :src="activeVideoUrl"
                            controls
                            playsinline
                            preload="metadata"
                            class="mx-auto max-h-[360px] w-full object-contain bg-black rounded"
                        ></video>
                    </div>
                </template>

                @if ($isEdit && $existingVideoFileUrl !== '')
                    <div class="pt-1">
                        <input type="hidden" name="remove_video_file" value="0">
                        <label for="remove_video_file" class="inline-flex items-center gap-2.5 text-[13px] font-medium text-danger cursor-pointer">
                            <input
                                id="remove_video_file"
                                name="remove_video_file"
                                type="checkbox"
                                value="1"
                                x-model="markedForRemoval"
                                @checked($initialRemoveVideoFile)
                                class="h-4 w-4 rounded border-danger-border text-danger focus:ring-danger/30 cursor-pointer"
                            >
                            <span>Hapus file video lokal saat disimpan (kembali menggunakan embed URL)</span>
                        </label>
                    </div>
                @endif

                <p x-show="clientError !== ''" x-cloak role="alert" class="text-[13px] font-medium text-danger" x-text="clientError"></p>

                @error('video_file')
                    <p id="video-file-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-danger leading-snug">
                        <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>
        </div>
    </section>

    {{-- Bagian 3: Thumbnail Kustom WebP (Opsional) --}}
    <section aria-labelledby="heading-video-thumbnail" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-video-thumbnail" class="font-editorial text-xl font-medium text-navy-900">
                Thumbnail Kustom (Opsional)
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Unggah poster/thumbnail lokal (WebP bebas EXIF) dalam <strong>semua rasio aspek</strong> (16:9, 4:3, 1:1, 4:5, 9:16/Reels, atau bebas) tanpa terpotong. Untuk YouTube, jika dikosongkan sistem otomatis menampilkan thumbnail fallback YouTube.
            </p>
        </div>

        <div
            class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6"
            x-data="editorialImageField(@js([
                'initialUrl' => $existingCustomThumbUrl,
                'maxUploadKb' => $maxUploadKb ?? 10240,
                'removeChecked' => $initialRemoveThumbnail,
            ]))"
        >
            <div class="flex flex-col sm:flex-row items-start gap-5">
                {{-- Pratinjau Utuh Semua Rasio Aspek (Tanpa Crop) --}}
                <div class="w-full sm:w-56 shrink-0">
                    <div class="flex flex-wrap items-center justify-between gap-1.5 mb-2">
                        <p class="text-[13px] font-medium text-ink-muted">Pratinjau Thumbnail</p>
                        <span
                            x-show="activePreviewUrl !== '' && aspectLabel !== ''"
                            x-cloak
                            class="text-[11px] font-medium font-mono text-navy-800 bg-navy-50 border border-navy-100 rounded px-1.5 py-0.5 tabular-nums"
                            x-text="aspectLabel"
                        ></span>
                        <span
                            x-show="activePreviewUrl === '' && embedInfo.fallbackThumbnailUrl !== ''"
                            x-cloak
                            class="text-[11px] font-medium text-navy-800 bg-navy-50 border border-navy-100 rounded px-1.5 py-0.5"
                        >
                            Fallback YouTube
                        </span>
                    </div>

                    <div
                        :class="(activePreviewUrl !== '' || embedInfo.fallbackThumbnailUrl !== '') ? 'bg-navy-950' : 'bg-warm-stone'"
                        class="min-h-[140px] max-h-[280px] w-full rounded-md overflow-hidden border border-hairline flex items-center justify-center"
                    >
                        <template x-if="activePreviewUrl !== ''">
                            <img
                                :src="activePreviewUrl"
                                @load="onPreviewLoad($event)"
                                alt="Pratinjau thumbnail kustom video"
                                class="max-h-[280px] w-full object-contain"
                            >
                        </template>
                        <template x-if="activePreviewUrl === '' && embedInfo.fallbackThumbnailUrl !== ''">
                            <img
                                :src="embedInfo.fallbackThumbnailUrl"
                                alt="Pratinjau thumbnail otomatis YouTube"
                                class="max-h-[280px] w-full object-contain"
                            >
                        </template>
                        <template x-if="activePreviewUrl === '' && embedInfo.fallbackThumbnailUrl === ''">
                            <div class="p-4 text-center text-ink-muted/75">
                                <svg class="mx-auto h-7 w-7 mb-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.5l5 2.5-5 2.5v-5z"/>
                                </svg>
                                <span class="block text-[12px]">Belum ada thumbnail</span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Kontrol File & Opsi Hapus --}}
                <div class="flex-1 min-w-0 w-full space-y-3">
                    <div>
                        <label for="thumbnail" class="block text-[14px] font-medium text-ink-900 mb-1.5">
                            {{ $existingCustomThumbUrl !== '' ? 'Ganti Thumbnail Kustom (Opsional)' : 'Unggah Thumbnail Kustom (Opsional)' }}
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
                            class="block w-full text-[14px] text-ink-700 file:mr-3 file:min-h-[44px] file:rounded-md file:border file:border-hairline file:bg-warm-stone file:px-4 file:py-2 file:text-[14px] file:font-medium file:text-navy-900 hover:file:bg-[#EAE6DD] file:cursor-pointer cursor-pointer rounded-md border border-hairline bg-surface p-1.5"
                        >

                        <p id="video-thumb-hint" class="mt-2 text-[13px] text-ink-muted leading-snug">
                            Format JPG, PNG, WebP, atau HEIC (maks. {{ $maxMb }} MB). Mendukung semua rasio aspek (16:9, 4:3, 1:1, 4:5, 9:16/Reels) — otomatis dikonversi ke WebP bebas EXIF maks. 1280×1600 px tanpa crop.
                        </p>
                    </div>

                    <div
                        x-show="embedInfo.provider === 'instagram' && activePreviewUrl === ''"
                        x-cloak
                        class="rounded-md border border-gold/45 bg-gold-soft/55 px-3.5 py-2.5 text-[13px] text-navy-900 leading-relaxed"
                    >
                        <strong>Saran untuk Instagram:</strong> Instagram tidak menyediakan thumbnail otomatis permanen. Unggah poster/tangkapan layar video (rasio 9:16, 4:5, 1:1, atau 16:9) agar kartu video tampil jelas di galeri publik.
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

                    @if ($isEdit && $existingCustomThumbUrl !== '')
                        <div class="pt-1">
                            <input type="hidden" name="remove_thumbnail" value="0">
                            <label for="remove_thumbnail" class="inline-flex items-center gap-2.5 text-[13px] font-medium text-danger cursor-pointer">
                                <input
                                    id="remove_thumbnail"
                                    name="remove_thumbnail"
                                    type="checkbox"
                                    value="1"
                                    x-model="markedForRemoval"
                                    @checked($initialRemoveThumbnail)
                                    class="h-4 w-4 rounded border-danger-border text-danger focus:ring-danger/30 cursor-pointer"
                                >
                                <span>Hapus thumbnail kustom saat disimpan (gunakan fallback YouTube jika tersedia)</span>
                            </label>
                        </div>
                    @endif

                    <p x-show="clientError !== ''" x-cloak role="alert" class="text-[13px] font-medium text-danger" x-text="clientError"></p>

                    @error('thumbnail')
                        <p id="video-thumb-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-danger leading-snug">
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

    {{-- Bagian 4: Video Unggulan & Status Publikasi (FR-13) --}}
    <section aria-labelledby="heading-video-publication" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-video-publication" class="font-editorial text-xl font-medium text-navy-900">
                Video Unggulan &amp; Izin Publikasi
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Hanya <strong>1 video aktif</strong> yang dapat menjadi Video Unggulan utama di bagian atas galeri. Status <strong>Publik</strong> mewajibkan verifikasi checklist izin publikasi.
            </p>
        </div>

        <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
            {{-- Toggle Video Unggulan (Single is_featured) --}}
            <div
                :class="isFeatured ? 'border-gold/55 bg-gold-soft/55' : 'border-hairline bg-warm-paper/75'"
                class="rounded-md border p-4 transition-colors duration-150"
            >
                <input type="hidden" name="is_featured" value="0">

                <label for="is_featured" class="flex items-start gap-3.5 cursor-pointer">
                    <input
                        id="is_featured"
                        name="is_featured"
                        type="checkbox"
                        value="1"
                        x-model="isFeatured"
                        @checked($initialFeatured)
                        class="mt-1 h-5 w-5 shrink-0 rounded border-border-strong text-navy focus:ring-navy/30 cursor-pointer"
                    >
                    <span class="space-y-1">
                        <span class="block text-[14px] font-semibold text-navy-900 leading-snug">
                            Tandai sebagai Video Unggulan Utama (Featured)
                        </span>
                        <span class="block text-[13px] text-ink-700 leading-relaxed">
                            Ditampilkan dengan ukuran panggung besar di bagian paling atas Galeri Video pada halaman utama.
                            @if ($currentFeatured)
                                <span class="block mt-1 text-gold-dark font-medium">
                                    Catatan: Video unggulan saat ini adalah "{{ $currentFeatured->title }}". Mengaktifkan opsi ini otomatis memindahkan status unggulan ke video ini.
                                </span>
                            @endif
                        </span>
                    </span>
                </label>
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

            {{-- Kotak Checklist Izin Publikasi Wajib (FR-13) --}}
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
                            Saya memastikan karya video ini telah memperoleh izin publikasi resmi dan bebas dari detail pengamanan sensitif maupun pelanggaran privasi WBP.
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
                        Video tidak dapat disimpan dengan status <strong>Publik</strong> sebelum kotak konfirmasi izin publikasi dicentang.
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
                <x-button variant="secondary" :href="route('admin.videos.index')">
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
