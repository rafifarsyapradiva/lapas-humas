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
    <x-alert type="error" class="mb-6">
        Penyimpanan album belum berhasil. Mohon periksa pesan validasi pada kolom yang ditandai di bawah ini.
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
    class="space-y-8"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Bagian 1: Informasi Dasar Album --}}
    <section aria-labelledby="heading-album-metadata" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-album-metadata" class="font-editorial text-xl font-medium text-navy-900">
                Informasi Album Acara
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Lengkapi judul kegiatan, kategori, tanggal pelaksanaan, kredit fotografer, dan ringkasan acara agar arsip mudah dicari publik dan mitra.
            </p>
        </div>

        <div class="lg:col-span-8 rounded-lg border border-hairline bg-surface p-5 sm:p-6 space-y-5">
            <x-form-input
                name="title"
                label="Judul Album Kegiatan"
                :value="$initialTitle"
                x-model="source"
                @input="onSourceInput()"
                placeholder="Contoh: Pelatihan Batik Tulis & Kemandirian Warga Binaan"
                maxlength="200"
                :required="true"
            />

            <div class="space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="slug" class="block text-[14px] font-medium text-ink-900">
                        Slug URL Album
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
                    placeholder="pelatihan-batik-tulis-kemandirian"
                    @if ($errors->has('slug')) aria-invalid="true" aria-describedby="slug-hint slug-error" @else aria-describedby="slug-hint" @endif
                    class="editorial-field font-mono px-3.5 py-2.5 text-[14px] placeholder:text-ink-muted/70"
                >

                <p id="slug-hint" class="text-[13px] text-ink-muted leading-snug">
                    Digunakan pada tautan publik <code class="font-mono text-[12px]">/galeri/{slug}</code>. Kosongkan agar dibuat otomatis secara unik.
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

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-form-select
                    name="category_id"
                    label="Kategori Kegiatan"
                    placeholder="Pilih kategori kegiatan"
                    :options="$categoryOptions"
                    :selected="$initialCategoryId"
                    :required="true"
                />

                <x-form-input
                    name="event_date"
                    type="date"
                    label="Tanggal Pelaksanaan"
                    :value="$initialEventDate"
                    :required="true"
                />
            </div>

            <x-form-input
                name="photographer"
                label="Kredit Fotografer / Tim Dokumentasi"
                :value="$initialPhotographer"
                placeholder="Contoh: Tim Humas Lapas Perempuan Semarang"
                maxlength="150"
                hint="Opsional — ditampilkan sebagai atribusi pada halaman detail album."
            />

            <x-form-textarea
                name="description"
                label="Deskripsi Singkat Acara"
                :value="$initialDescription"
                :rows="4"
                maxlength="5000"
                placeholder="Tuliskan konteks singkat kegiatan, peserta, dan tujuan acara..."
                hint="Ditampilkan sebagai pengantar album di halaman detail galeri."
            />
        </div>
    </section>

    {{-- Bagian 2: Status Publikasi & Checklist Etika Publikasi (FR-13) --}}
    <section aria-labelledby="heading-album-publication" class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 pt-6 border-t border-hairline">
        <div class="lg:col-span-4 space-y-1.5">
            <h2 id="heading-album-publication" class="font-editorial text-xl font-medium text-navy-900">
                Status &amp; Izin Publikasi
            </h2>
            <p class="text-[14px] text-ink-muted leading-relaxed">
                Sesuai etika publikasi pemasyarakatan, album hanya dapat berstatus <strong>Publik</strong> setelah memperoleh konfirmasi izin tayang dan bebas detail keamanan sensitif.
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
                            Saya memastikan dokumentasi ini telah memperoleh izin publikasi dan tidak menampilkan detail keamanan sensitif atau privasi WBP tanpa persetujuan.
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
                        Album tidak dapat disimpan dengan status <strong>Publik</strong> sebelum kotak konfirmasi izin publikasi di atas dicentang. Ubah ke <strong>Draft</strong> atau centang persetujuan terlebih dahulu.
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
                <x-button variant="secondary" :href="route('admin.albums.index')">
                    Batal
                </x-button>

                <x-button type="submit" variant="primary">
                    {{ $submitLabel }}
                </x-button>
            </div>
        </div>
    </section>
</form>
