@php
    use App\Enums\PublishStatus;

    $isEdit = isset($album) && $album !== null;
    $initialTitle = (string) old('title', $isEdit ? $album->title : '');
    $initialSlug = (string) old('slug', $isEdit ? $album->slug : '');
    $initialCategoryId = old('category_id', $isEdit ? $album->category_id : null);
    $initialEventDate = (string) old(
        'event_date',
        $isEdit ? ($album->event_date?->format('Y-m-d') ?? '') : ($defaultEventDate ?? now()->format('Y-m-d'))
    );
    $initialDescription = (string) old('description', $isEdit ? ($album->description ?? '') : '');
    $initialPhotographer = (string) old('photographer', $isEdit ? ($album->photographer ?? '') : '');
    $initialStatus = (string) old(
        'status',
        $isEdit ? $album->status->value : PublishStatus::Draft->value
    );
    $initialCleared = filter_var(
        old('is_cleared_for_public', $isEdit ? $album->is_cleared_for_public : false),
        FILTER_VALIDATE_BOOLEAN
    );

    $categoryOptions = $categories->pluck('name', 'id')->all();
@endphp

@if ($errors->any())
    <x-alert type="error" class="rounded-[14px]">
        Periksa kembali kolom yang ditandai sebelum menyimpan.
    </x-alert>
@endif

<form
    method="POST"
    action="{{ $action }}"
    x-data="editorialAlbumForm(@js([
        'source' => $initialTitle,
        'slug' => $initialSlug,
        'locked' => $isEdit || $initialSlug !== '',
        'status' => $initialStatus,
        'cleared' => $initialCleared,
    ]))"
    class="admin-card p-5 sm:p-6 space-y-6"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Bagian 1: Informasi Dasar Album --}}
    <section aria-labelledby="heading-album-metadata" class="space-y-4">
        <h2 id="heading-album-metadata" class="text-[15px] font-semibold text-navy-950 tracking-tight">
            Informasi Album
        </h2>

        <x-form-input
            name="title"
            label="Judul Album"
            :value="$initialTitle"
            x-model="source"
            @input="onSourceInput()"
            placeholder="Contoh: Pelatihan Batik Tulis Warga Binaan"
            maxlength="200"
            :required="true"
        />

        <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
                <label for="slug" class="block text-[14px] font-medium text-navy-950">
                    Slug URL
                </label>
                <button
                    type="button"
                    @click="regenerate()"
                    class="text-[12.5px] font-medium text-navy-700 hover:text-navy-950 underline underline-offset-2 cursor-pointer"
                >
                    Buat dari judul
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
                placeholder="pelatihan-batik-tulis-warga-binaan"
                @if ($errors->has('slug')) aria-invalid="true" aria-describedby="slug-hint slug-error" @else aria-describedby="slug-hint" @endif
                class="editorial-field px-3.5 py-2.5 text-[14px] placeholder:text-slate-400"
            >

            <p id="slug-hint" class="text-[12px] text-slate-500">
                Tautan publik: <code class="font-medium text-navy-800">/galeri/{slug}</code>
            </p>

            @error('slug')
                <p id="slug-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-select
                name="category_id"
                label="Kategori"
                placeholder="Pilih kategori"
                :options="$categoryOptions"
                :selected="$initialCategoryId"
                :required="true"
            />

            <x-form-input
                name="event_date"
                type="date"
                label="Tanggal Kegiatan"
                :value="$initialEventDate"
                :required="true"
            />
        </div>

        <x-form-input
            name="photographer"
            label="Fotografer"
            :value="$initialPhotographer"
            placeholder="Contoh: Tim Humas LPP Semarang"
            maxlength="150"
        />

        <x-form-textarea
            name="description"
            label="Deskripsi"
            :value="$initialDescription"
            :rows="3"
            maxlength="5000"
            placeholder="Ringkasan singkat kegiatan (opsional)..."
        />
    </section>

    {{-- Bagian 2: Publikasi --}}
    <section aria-labelledby="heading-album-publication" class="pt-5 border-t border-navy-900/[0.07] space-y-4">
        <h2 id="heading-album-publication" class="text-[15px] font-semibold text-navy-950 tracking-tight">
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
            :class="needsClearanceWarning ? 'border-red-300 bg-red-50/70' : (cleared ? 'border-teal/35 bg-teal-soft/60' : 'border-navy-900/10 bg-white/60')"
            class="rounded-[10px] border p-3.5 transition-colors duration-150"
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
                        Saya memastikan dokumentasi ini telah memperoleh izin publikasi
                    </span>
                    <span class="block text-[12.5px] text-slate-600 leading-relaxed">
                        Foto bebas detail keamanan sensitif dan menjaga privasi WBP.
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

    <div class="pt-4 border-t border-navy-900/[0.07] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
        <x-button variant="secondary" :href="route('admin.albums.index')">
            Batal
        </x-button>

        <x-button type="submit" variant="primary">
            {{ $submitLabel }}
        </x-button>
    </div>
</form>
