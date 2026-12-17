@php
    $isEdit = isset($category) && $category !== null;
    $initialName = (string) old('name', $isEdit ? $category->name : '');
    $initialSlug = (string) old('slug', $isEdit ? $category->slug : '');
    $initialDescription = (string) old('description', $isEdit ? ($category->description ?? '') : '');
    $initialSortOrder = old('sort_order', $isEdit ? $category->sort_order : ($nextSortOrder ?? 1));
@endphp

@if ($errors->any())
    <x-alert type="error" class="mb-6">
        Mohon periksa kembali isian formulir kategori yang ditandai di bawah ini.
    </x-alert>
@endif

<div
    x-data="editorialSlugField(@js([
        'source' => $initialName,
        'slug' => $initialSlug,
        'locked' => $isEdit || $initialSlug !== '',
    ]))"
    class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8"
>
    <div class="lg:col-span-4 space-y-2">
        <h2 class="font-editorial text-xl font-medium text-navy-900">
            Detail Kategori Kegiatan
        </h2>
        <p class="text-[14px] text-ink-muted leading-relaxed">
            Kategori kegiatan digunakan sebagai tab filter di beranda dan halaman arsip galeri publik. Gunakan nama yang singkat, formal, dan konsisten.
        </p>

        @if ($isEdit && ($category->albums_count ?? 0) > 0)
            <div class="pt-2">
                <x-alert type="info">
                    Kategori ini sedang digunakan oleh <strong>{{ $category->albums_count }} album</strong> dokumentasi.
                </x-alert>
            </div>
        @endif
    </div>

    <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6">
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
                    <label for="slug" class="block text-[14px] font-medium text-ink-900">
                        Slug URL
                    </label>
                    <button
                        type="button"
                        @click="regenerate()"
                        class="text-[13px] font-medium text-navy-700 hover:text-navy-900 underline underline-offset-2 cursor-pointer"
                    >
                        Buat otomatis dari nama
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
                    class="editorial-field font-mono px-3.5 py-2.5 text-[14px] placeholder:text-ink-muted/70"
                >

                <p id="slug-hint" class="text-[13px] text-ink-muted leading-snug">
                    Kosongkan untuk membuat slug otomatis secara unik. Hanya huruf kecil, angka, dan tanda hubung (-).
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

            <x-form-textarea
                name="description"
                label="Deskripsi Singkat"
                :value="$initialDescription"
                :rows="3"
                maxlength="500"
                placeholder="Penjelasan ringkas mengenai cakupan kegiatan pada kategori ini (opsional)."
                hint="Maksimal 500 karakter."
            />

            <div class="max-w-[220px]">
                <x-form-input
                    name="sort_order"
                    type="number"
                    label="Urutan Tampil"
                    :value="$initialSortOrder"
                    min="0"
                    max="9999"
                    step="1"
                    hint="Angka lebih kecil tampil lebih awal pada filter publik."
                    :required="true"
                />
            </div>

            <div class="pt-4 border-t border-hairline flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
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
