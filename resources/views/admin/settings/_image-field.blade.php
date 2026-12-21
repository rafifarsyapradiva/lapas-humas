@php
    $aspectClass = $aspectClass ?? 'aspect-editorial-card';
    $fitClass = $fitClass ?? 'object-cover';
    $previewContainerClass = $previewContainerClass ?? 'bg-slate-100';
    $maxMb = (int) round(($maxUploadKb ?? 10240) / 1024);
    $removeChecked = filter_var(old($removeField, false), FILTER_VALIDATE_BOOLEAN);
    $hasCurrentImage = is_string($currentUrl) && trim($currentUrl) !== '';
    $allowRemove = $allowRemove ?? $hasCurrentImage;
    $inputId = 'setting-' . str_replace('_', '-', $name);
@endphp

<div
    class="admin-subcard p-4"
    x-data="editorialImageField(@js([
        'initialUrl' => $hasCurrentImage ? $currentUrl : '',
        'maxUploadKb' => $maxUploadKb ?? 10240,
        'removeChecked' => $removeChecked,
    ]))"
>
    <div class="flex flex-col sm:flex-row items-start gap-4">
        <div class="w-full sm:w-40 shrink-0">
            <div class="relative {{ $aspectClass }} w-full rounded-[12px] overflow-hidden border border-white/80 shadow-[0_0_0_1px_rgba(15,36,62,0.08)] {{ $previewContainerClass }} flex items-center justify-center">
                <template x-if="activePreviewUrl !== ''">
                    <img
                        :src="activePreviewUrl"
                        alt="Pratinjau {{ $label }}"
                        width="160"
                        height="120"
                        loading="lazy"
                        decoding="async"
                        @load="onPreviewLoad($event)"
                        class="h-full w-full {{ $fitClass }}"
                    >
                </template>
                <template x-if="activePreviewUrl === ''">
                    <div class="p-3 text-center text-slate-400">
                        <svg class="mx-auto h-5 w-5 mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <circle cx="8.5" cy="10" r="1.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                        </svg>
                        <span class="block text-[11.5px]">Kosong</span>
                    </div>
                </template>
                <span
                    x-show="activePreviewUrl !== '' && aspectLabel !== ''"
                    x-cloak
                    x-text="aspectLabel"
                    class="absolute bottom-1.5 right-1.5 rounded-full bg-navy-950/82 border border-white/20 px-2 py-0.5 text-[10px] font-medium text-white tabular-nums"
                ></span>
            </div>
        </div>

        <div class="flex-1 min-w-0 w-full space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <label for="{{ $inputId }}" class="block text-[14px] font-medium text-navy-950 leading-snug">
                    {{ $label }}
                </label>
                @if ($hasCurrentImage)
                    <span
                        x-show="!markedForRemoval && previewUrl === ''"
                        class="shrink-0 text-[11.5px] font-medium text-emerald-700"
                    >
                        Terpasang
                    </span>
                @endif
            </div>

            <div class="admin-upload-zone p-2">
                <input
                    x-ref="fileInput"
                    id="{{ $inputId }}"
                    name="{{ $name }}"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.heic,.heif,image/jpeg,image/png,image/webp,image/heic,image/heif"
                    @change="onFileChange($event)"
                    :disabled="converting"
                    @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $inputId }}-hint {{ $inputId }}-error" @else aria-describedby="{{ $inputId }}-hint" @endif
                    class="block w-full text-[13px] text-slate-600 file:mr-3 file:min-h-[34px] file:rounded-full file:border file:border-white/90 file:bg-white/85 file:px-3.5 file:py-1 file:text-[13px] file:font-medium file:text-navy-900 file:shadow-[0_0_0_1px_rgba(15,36,62,0.08)] hover:file:bg-white file:cursor-pointer cursor-pointer focus:outline-none"
                >
            </div>

            <p id="{{ $inputId }}-hint" class="text-[12px] text-slate-500 leading-snug">
                {{ $hint }} Maks. {{ $maxMb }} MB (JPG/PNG/WebP/HEIC).
            </p>

            <div x-show="converting" x-cloak role="status" class="flex items-center gap-2 text-[12.5px] font-medium text-navy-900">
                <svg class="h-3.5 w-3.5 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" class="opacity-25"/>
                    <path stroke-linecap="round" d="M21 12a9 9 0 00-9-9"/>
                </svg>
                <span>Mengonversi HEIC (<strong x-text="fileName"></strong>)...</span>
            </div>

            <div x-show="!converting && fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-[10px] bg-teal-soft/75 ring-1 ring-inset ring-teal/20 px-3 py-1.5 text-[12.5px] text-teal-dark">
                <span class="truncate">
                    <strong x-text="fileName"></strong> (<span x-text="fileSizeText"></span>)
                </span>
                <button
                    type="button"
                    @click="clearSelection()"
                    class="font-medium text-navy-900 underline underline-offset-2 hover:text-red-700 cursor-pointer"
                >
                    Batal
                </button>
            </div>

            @if ($hasCurrentImage && $allowRemove)
                <div>
                    <input type="hidden" name="{{ $removeField }}" value="0">
                    <label for="{{ $inputId }}-remove" class="inline-flex items-center gap-2 text-[12.5px] font-medium text-red-700 hover:text-red-800 cursor-pointer">
                        <input
                            id="{{ $inputId }}-remove"
                            name="{{ $removeField }}"
                            type="checkbox"
                            value="1"
                            x-model="markedForRemoval"
                            @checked($removeChecked)
                            class="h-4 w-4 rounded border-red-300 text-red-600 focus:ring-red-500/25 cursor-pointer"
                        >
                        <span>Hapus saat disimpan</span>
                    </label>
                </div>
            @endif

            <p x-show="clientError !== ''" x-cloak role="alert" class="text-[12.5px] font-medium text-red-700" x-text="clientError"></p>

            @error($name)
                <p id="{{ $inputId }}-error" role="alert" class="text-[12.5px] font-medium text-red-700 leading-snug">
                    {{ $message }}
                </p>
            @enderror
        </div>
    </div>
</div>
