@php
    $isEdit = isset($socialLink) && $socialLink !== null;
    $initialPlatform = (string) old('platform', $isEdit ? $socialLink->platform : 'instagram');
    $initialLabel = (string) old('label', $isEdit ? $socialLink->label : '');
    $initialHandle = (string) old('handle', $isEdit ? ($socialLink->handle ?? '') : '');
    $initialUrl = (string) old('url', $isEdit ? ($socialLink->url ?? '') : '');
    $initialSortOrder = old('sort_order', $isEdit ? $socialLink->sort_order : ($nextSortOrder ?? 1));
    $initialIsActive = filter_var(old('is_active', $isEdit ? $socialLink->is_active : true), FILTER_VALIDATE_BOOLEAN);
@endphp

@if ($errors->any())
    <x-alert type="error" class="mb-5 rounded-[14px]">
        Mohon periksa kembali isian formulir yang ditandai.
    </x-alert>
@endif

@if (is_string(session('warning')) && trim((string) session('warning')) !== '')
    <x-alert type="warning" title="URL Diperlukan" :dismissible="true" class="mb-5 rounded-[14px]">
        {{ session('warning') }}
    </x-alert>
@endif

<div
    x-data="{
        platform: @js($initialPlatform),
        label: @js($initialLabel),
        handle: @js($initialHandle),
        isActive: @js($initialIsActive),
        platformMeta: @js($platformMeta),
        onPlatformChange() {
            const meta = this.platformMeta[this.platform];
            if (meta && this.label.trim() === '') {
                this.label = meta.name;
            }
        },
        currentPlaceholderUrl() {
            return this.platformMeta[this.platform]?.placeholder_url || 'https://...';
        },
        currentPlaceholderHandle() {
            return this.platformMeta[this.platform]?.placeholder_handle || '@akunresmi';
        },
    }"
    class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start"
>
    <div class="lg:col-span-4 space-y-4 pt-1">
        <div class="space-y-2">
            <h2 class="text-[15.5px] font-semibold text-navy-950 tracking-tight">
                Detail Kanal Media Sosial
            </h2>
            <p class="text-[13px] text-slate-600 leading-relaxed">
                Tautan yang berstatus <strong>Aktif</strong> dan memiliki URL valid akan otomatis tampil pada Header (desktop &amp; menu seluler) serta Footer portal publik.
            </p>
        </div>

        {{-- Pratinjau Ikon & Tampilan --}}
        <div class="admin-card p-4 space-y-3">
            <p class="text-[11.5px] font-semibold uppercase tracking-wider text-slate-500">
                Pratinjau Ikon &amp; Label
            </p>
            <div class="flex items-center gap-3">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-navy text-white shadow-sm">
                    @foreach (array_keys($platformMeta) as $platformKey)
                        <x-social-icon
                            :platform="$platformKey"
                            x-show="platform === @js($platformKey)"
                            x-cloak
                            class="h-4.5 w-4.5"
                        />
                    @endforeach
                </span>
                <div class="min-w-0">
                    <p class="text-[14px] font-semibold text-navy-950 truncate" x-text="label.trim() !== '' ? label : (platformMeta[platform]?.name || 'Media Sosial')"></p>
                    <p class="text-[12.5px] text-slate-500 truncate" x-text="handle.trim() !== '' ? handle : currentPlaceholderHandle()"></p>
                </div>
            </div>
        </div>
    </div>

    <div class="lg:col-span-8 admin-card p-5 sm:p-6">
        <form method="POST" action="{{ $action }}" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-select
                    name="platform"
                    label="Platform"
                    :options="$platformOptions"
                    :selected="$initialPlatform"
                    x-model="platform"
                    @change="onPlatformChange()"
                    :required="true"
                />

                <x-form-input
                    name="label"
                    label="Label Tampilan"
                    :value="$initialLabel"
                    x-model="label"
                    placeholder="Contoh: Instagram"
                    maxlength="80"
                    :required="true"
                />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-input
                    name="handle"
                    label="Nama Akun / Handle"
                    :value="$initialHandle"
                    x-model="handle"
                    x-bind:placeholder="currentPlaceholderHandle()"
                    maxlength="100"
                    hint="Opsional. Ditampilkan pada menu mobile & footer."
                />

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

            <x-form-input
                name="url"
                type="url"
                label="URL Profil Resmi"
                :value="$initialUrl"
                x-bind:placeholder="currentPlaceholderUrl()"
                maxlength="500"
                hint="Wajib diawali https:// atau http://. Boleh dikosongkan selama status nonaktif."
            />

            <div class="rounded-2xl border border-navy-900/10 bg-navy-900/[0.02] p-4">
                <input type="hidden" name="is_active" value="0">
                <label for="is_active" class="flex items-start gap-3 cursor-pointer">
                    <input
                        id="is_active"
                        name="is_active"
                        type="checkbox"
                        value="1"
                        x-model="isActive"
                        @checked($initialIsActive)
                        class="mt-0.5 h-4.5 w-4.5 rounded border-slate-300 text-navy focus:ring-navy cursor-pointer"
                    >
                    <span class="space-y-0.5">
                        <span class="block text-[14px] font-medium text-navy-950">
                            Aktifkan dan tampilkan di portal publik
                        </span>
                        <span class="block text-[12.5px] text-slate-500 leading-snug">
                            Jika dicentang, URL profil wajib diisi dengan tautan resmi yang valid (https://).
                        </span>
                    </span>
                </label>
                @error('is_active')
                    <p role="alert" class="mt-2 text-[13px] font-medium text-danger leading-snug">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="pt-4 border-t border-navy-900/[0.06] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                <x-button variant="secondary" :href="route('admin.social-links.index')">
                    Batal
                </x-button>

                <x-button type="submit" variant="primary">
                    {{ $submitLabel }}
                </x-button>
            </div>
        </form>
    </div>
</div>
