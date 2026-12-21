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
        Periksa kembali kolom yang ditandai sebelum menyimpan.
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

    {{-- Kolom Kiri: Form --}}
    <div
        class="xl:col-span-8 admin-card p-5 sm:p-6 space-y-6"
        x-data="{
            caption: @js($initialCaption),
            postType: @js($initialPostType),
            postedAt: @js($initialPostedAt),
            previewUrl: @js($isEdit ? ($highlight->thumbnail_url ?? '') : ''),
        }"
        x-effect="$dispatch('ig-sync', { caption, postType, postedAt, previewUrl })"
        @ig-thumb.window="previewUrl = $event.detail"
    >
        {{-- Bagian 1: Postingan --}}
        <section aria-labelledby="heading-ig-metadata" class="space-y-4">
            <h2 id="heading-ig-metadata" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                Postingan
            </h2>

            <div class="space-y-2">
                <x-form-input
                    name="post_url"
                    type="url"
                    label="URL Postingan Instagram"
                    :value="$initialPostUrl"
                    x-model="postUrl"
                    placeholder="https://www.instagram.com/p/KodePostingan/"
                    maxlength="500"
                    :required="true"
                />

                <div x-show="urlState !== 'empty'" x-cloak class="text-[12.5px]" aria-live="polite">
                    <span
                        x-show="urlState === 'valid'"
                        class="inline-flex items-center gap-1.5 text-emerald-800 font-medium"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        URL Instagram valid
                    </span>

                    <span
                        x-show="urlState === 'invalid'"
                        class="inline-flex items-center gap-1.5 text-red-700 font-medium"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-red-500" aria-hidden="true"></span>
                        Gunakan tautan instagram.com (/p/ atau /reel/)
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-form-select
                    name="post_type"
                    label="Tipe Konten"
                    :options="$postTypeOptions"
                    :selected="$initialPostType"
                    x-model="postType"
                    :required="true"
                />

                <x-form-input
                    name="posted_at"
                    type="date"
                    label="Tanggal Posting"
                    :value="$initialPostedAt"
                    x-model="postedAt"
                />

                <x-form-input
                    name="sort_order"
                    type="number"
                    label="Urutan Tampil"
                    :value="$initialSortOrder"
                    min="0"
                    max="99999"
                    :required="true"
                />
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="caption" class="block text-[14px] font-medium text-ink-900">
                        Caption Ringkas
                    </label>
                    <span class="text-[12px] text-slate-400 tabular-nums" x-text="`${caption.length}/2200`"></span>
                </div>

                <textarea
                    id="caption"
                    name="caption"
                    rows="3"
                    maxlength="2200"
                    x-model="caption"
                    placeholder="Ringkasan singkat isi unggahan..."
                    @if ($errors->has('caption')) aria-invalid="true" aria-describedby="caption-error" @endif
                    class="editorial-field px-3.5 py-2.5 text-base sm:text-[15px] leading-relaxed placeholder:text-ink-muted/70"
                >{{ $initialCaption }}</textarea>

                @error('caption')
                    <p id="caption-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                        {{ $message }}
                    </p>
                @enderror
            </div>
        </section>

        {{-- Bagian 2: Thumbnail --}}
        <section
            aria-labelledby="heading-ig-thumbnail"
            class="pt-5 border-t border-navy-900/[0.07] space-y-3"
            x-data="editorialImageField(@js([
                'initialUrl' => $isEdit ? ($highlight->thumbnail_url ?? '') : '',
                'maxUploadKb' => $maxUploadKb ?? 10240,
            ]))"
            x-effect="$dispatch('ig-thumb', activePreviewUrl)"
        >
            <h2 id="heading-ig-thumbnail" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                Thumbnail
            </h2>

            <div class="admin-upload-zone p-4">
                <label for="thumbnail" class="block text-[13.5px] font-medium text-navy-950 mb-2 cursor-pointer">
                    <span>{{ $isEdit ? 'Ganti gambar (opsional)' : 'Pilih gambar' }}</span>
                    @if (! $isEdit)
                        <span class="text-danger ml-0.5" aria-hidden="true">*</span>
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
                    class="block w-full text-[13px] text-slate-700 file:mr-3 file:min-h-[34px] file:rounded-full file:border file:border-white/90 file:bg-white/85 file:px-3.5 file:py-1 file:text-[12.5px] file:font-medium file:text-navy-900 file:shadow-[0_0_0_1px_rgba(15,36,62,0.08)] hover:file:bg-white file:cursor-pointer cursor-pointer"
                >

                <p id="thumbnail-hint" class="mt-2 text-[12px] text-slate-500">
                    JPG, PNG, WebP, atau HEIC (maks. {{ $maxMb }} MB). Rasio ideal 4:5 atau 1:1.
                </p>
            </div>

            <div x-show="converting" x-cloak role="status" class="text-[13px] font-medium text-navy-900">
                Mengonversi foto HEIC (<strong x-text="fileName"></strong>)...
            </div>

            <div x-show="!converting && fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 text-[13px] text-teal-dark">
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

            <p x-show="clientError !== ''" x-cloak role="alert" class="text-[13px] font-medium text-danger" x-text="clientError"></p>

            @error('thumbnail')
                <p id="thumbnail-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                    {{ $message }}
                </p>
            @enderror
        </section>

        {{-- Bagian 3: Publikasi --}}
        <section aria-labelledby="heading-ig-publication" class="pt-5 border-t border-navy-900/[0.07] space-y-4">
            <h2 id="heading-ig-publication" class="text-[15px] font-semibold text-navy-950 tracking-tight">
                Publikasi
            </h2>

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
            <x-button variant="secondary" :href="route('admin.instagram.index')">
                Batal
            </x-button>

            <x-button type="submit" variant="primary">
                {{ $submitLabel }}
            </x-button>
        </div>
    </div>

    {{-- Kolom Kanan: Pratinjau Kartu 4:5 --}}
    <aside
        aria-label="Pratinjau kartu"
        class="xl:col-span-4 xl:sticky xl:top-24"
        x-data="{
            caption: @js($initialCaption),
            postType: @js($initialPostType),
            postedAt: @js($initialPostedAt),
            previewUrl: @js($isEdit ? ($highlight->thumbnail_url ?? '') : ''),
            typeLabel() {
                return { post: 'Post', carousel: 'Carousel', reels: 'Reels' }[this.postType] || 'Post';
            },
            formatDate() {
                if (!this.postedAt) return '';
                const parts = this.postedAt.split('-');
                if (parts.length !== 3) return this.postedAt;
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                return `${parseInt(parts[2], 10)} ${months[parseInt(parts[1], 10) - 1] || parts[1]} ${parts[0]}`;
            }
        }"
        @ig-sync.window="caption = $event.detail.caption; postType = $event.detail.postType; postedAt = $event.detail.postedAt; previewUrl = $event.detail.previewUrl"
    >
        <article class="admin-ig-preview">
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 border-b border-navy-900/[0.06]">
                <span class="text-[12.5px] font-semibold text-navy-950 truncate">
                    {{ $instagramHandle }}
                </span>
                <span
                    class="inline-flex items-center rounded-full bg-navy-50 px-2 py-0.5 text-[11px] font-medium text-navy-800"
                    x-text="typeLabel()"
                ></span>
            </div>

            <div class="aspect-instagram w-full bg-slate-100 flex items-center justify-center overflow-hidden">
                <template x-if="previewUrl !== ''">
                    <img
                        :src="previewUrl"
                        alt="Pratinjau thumbnail"
                        class="h-full w-full object-cover"
                    >
                </template>
                <template x-if="previewUrl === ''">
                    <div class="p-6 text-center text-slate-400">
                        <svg class="mx-auto h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                            <circle cx="12" cy="12" r="4"/>
                        </svg>
                    </div>
                </template>
            </div>

            <div class="p-3.5 space-y-2">
                <p class="text-[13px] text-slate-700 leading-relaxed line-clamp-3" x-show="caption.trim() !== ''" x-text="caption"></p>
                <p class="text-[13px] text-slate-400" x-show="caption.trim() === ''">Tanpa caption</p>

                <div class="flex items-center justify-between gap-2 text-[11.5px] text-slate-500 pt-1">
                    <span x-text="formatDate()"></span>
                    <span x-text="status === 'published' ? (cleared ? 'Publik' : 'Belum izin') : 'Draft'"></span>
                </div>
            </div>
        </article>
    </aside>
</form>

@push('scripts')
    @vite('resources/js/admin-media-forms.js')
@endpush
