@php
    $isEdit = isset($category) && $category !== null;
    $initialName = (string) old('name', $isEdit ? $category->name : '');
    $initialSlug = (string) old('slug', $isEdit ? $category->slug : '');
    $initialDescription = (string) old('description', $isEdit ? ($category->description ?? '') : '');
    $initialSortOrder = old('sort_order', $isEdit ? $category->sort_order : ($nextSortOrder ?? 1));
@endphp

@if ($errors->any())
    <x-alert type="error" class="mb-5 rounded-[14px]">
        Mohon periksa kembali isian formulir yang ditandai.
    </x-alert>
@endif

<div
    x-data="editorialSlugField(@js([
        'source' => $initialName,
        'slug' => $initialSlug,
        'locked' => $isEdit || $initialSlug !== '',
    ]))"
    class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start"
>
    <div class="lg:col-span-4 space-y-2 pt-1">
        <h2 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
            Detail Kategori
        </h2>
        <p class="text-[13px] text-slate-600 leading-relaxed">
            Dipakai sebagai kategori di Album Foto maupun Galeri Video. Mengubah nama kategori otomatis memperbarui seluruh album dan video terkait.
        </p>

        @if ($isEdit && (($category->albums_count ?? 0) > 0 || ($category->videos_count ?? 0) > 0))
            <p class="pt-1 text-[12.5px] text-slate-500">
                Sedang digunakan oleh
                @if (($category->albums_count ?? 0) > 0)
                    <strong class="font-medium text-navy-900">{{ $category->albums_count }} album</strong>
                @endif
                @if (($category->albums_count ?? 0) > 0 && ($category->videos_count ?? 0) > 0)
                    dan
                @endif
                @if (($category->videos_count ?? 0) > 0)
                    <strong class="font-medium text-navy-900">{{ $category->videos_count }} video</strong>
                @endif.
            </p>
        @endif
    </div>

    <div class="lg:col-span-8 admin-card p-5 sm:p-6">
        <form method="POST" action="{{ $action }}" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <x-form-input
                name="name"
                label="Nama Kategori"
                :value="$initialName"
                x-model="source"
                @input="onSourceInput()"
                placeholder="Contoh: Pembinaan Kemandirian"
                maxlength="120"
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
                        Buat dari nama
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
                    placeholder="pembinaan-kemandirian"
                    @if ($errors->has('slug')) aria-invalid="true" aria-describedby="slug-hint slug-error" @else aria-describedby="slug-hint" @endif
                    class="editorial-field px-3.5 py-2.5 text-[14px] placeholder:text-slate-400"
                >

                <p id="slug-hint" class="text-[12.5px] text-slate-500 leading-snug">
                    Kosongkan untuk membuat otomatis. Hanya huruf kecil, angka, dan tanda hubung.
                </p>

                @error('slug')
                    <p id="slug-error" role="alert" class="text-[13px] font-medium text-danger leading-snug">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <x-form-textarea
                name="description"
                label="Deskripsi"
                :value="$initialDescription"
                :rows="3"
                maxlength="500"
                placeholder="Ringkasan singkat cakupan kegiatan (opsional)."
            />

            <div class="max-w-[200px]">
                <x-form-input
                    name="sort_order"
                    type="number"
                    label="Urutan Tampil"
                    :value="$initialSortOrder"
                    min="0"
                    max="9999"
                    step="1"
                    hint="Angka kecil tampil lebih awal."
                    :required="true"
                />
            </div>

            <div class="pt-4 border-t border-navy-900/[0.06] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                <x-button variant="secondary" :href="route('admin.categories.index')">
                    Batal
                </x-button>

                <x-button type="submit" variant="primary">
                    {{ $submitLabel }}
                </x-button>
            </div>
        </form>
    </div>
</div>
