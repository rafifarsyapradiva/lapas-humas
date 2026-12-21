@php
    $aspectClass = $aspectClass ?? 'aspect-editorial-card';
    $fitClass = $fitClass ?? 'object-cover';
    $previewContainerClass = $previewContainerClass ?? 'bg-slate-100/70';
    $maxMb = (int) round(($maxUploadKb ?? 10240) / 1024);
    $removeChecked = filter_var(old($removeField, false), FILTER_VALIDATE_BOOLEAN);
    $hasCurrentImage = is_string($currentUrl) && trim($currentUrl) !== '';
    $allowRemove = $allowRemove ?? $hasCurrentImage;
    $inputId = 'setting-' . str_replace('_', '-', $name);
@endphp

<div
    class="ios-lg-well p-4 space-y-3"
    x-data="editorialImageField(@js([
        'initialUrl' => $hasCurrentImage ? $currentUrl : '',
        'maxUploadKb' => $maxUploadKb ?? 10240,
        'removeChecked' => $removeChecked,
    ]))"
>
    <div class="flex flex-col sm:flex-row items-start gap-4">
        {{-- Liquid Glass Thumbnail Preview --}}
        <div class="w-full sm:w-44 shrink-0">
            <div class="relative {{ $aspectClass }} w-full rounded-[14px] overflow-hidden ring-1 ring-white/90 shadow-[0_10px_22px_-12px_rgba(15,36,62,0.22)] {{ $previewContainerClass }} flex items-center justify-center">
                <template x-if="activePreviewUrl !== ''">
                    <img
                        :src="activePreviewUrl"
                        alt="Pratinjau {{ $label }}"
                        @load="onPreviewLoad($event)"
                        class="h-full w-full {{ $fitClass }}"
                    >
                </template>
                <template x-if="activePreviewUrl === ''">
                    <div class="p-3 text-center text-slate-400">
                        <svg class="mx-auto h-6 w-6 mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <circle cx="8.5" cy="10" r="1.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                        </svg>
                        <span class="block text-[11.5px] font-medium">Belum ada gambar</span>
                    </div>
                </template>
                <span
                    x-show="activePreviewUrl !== '' && aspectLabel !== ''"
                    x-cloak
                    x-text="aspectLabel"
                    class="absolute bottom-1.5 right-1.5 rounded-full bg-navy-950/65 px-2 py-0.5 text-[10px] font-medium text-white tabular-nums backdrop-blur-md ring-1 ring-white/25"
                ></span>
            </div>
        </div>

        {{-- Upload Controls --}}
        <div class="flex-1 min-w-0 w-full space-y-2.5">
            <div class="flex items-start justify-between gap-2">
                <label for="{{ $inputId }}" class="block text-[14px] font-semibold text-navy-950 leading-snug">
                    {{ $label }}
                </label>
                @if ($hasCurrentImage)
                    <span
                        x-show="!markedForRemoval && previewUrl === ''"
                        class="shrink-0 inline-flex items-center gap-1 rounded-full bg-emerald-50/90 px-2.5 py-0.5 text-[11px] font-medium text-emerald-800 ring-1 ring-inset ring-emerald-600/20 backdrop-blur-xs"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        Terpasang
                    </span>
                @endif
            </div>

            <div class="ios-lg-upload p-2">
                <input
                    x-ref="fileInput"
                    id="{{ $inputId }}"
                    name="{{ $name }}"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.heic,.heif,image/jpeg,image/png,image/webp,image/heic,image/heif"
                    @change="onFileChange($event)"
                    :disabled="converting"
                    @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $inputId }}-hint {{ $inputId }}-error" @else aria-describedby="{{ $inputId }}-hint" @endif
                    class="block w-full text-[13px] text-slate-600 file:mr-3 file:min-h-[36px] file:rounded-full file:border file:border-white/90 file:bg-white/85 file:px-4 file:py-1 file:text-[13px] file:font-medium file:text-navy-900 file:shadow-[0_4px_12px_-6px_rgba(15,36,62,0.22)] hover:file:bg-white file:cursor-pointer cursor-pointer focus:outline-none"
                >
            </div>

            <p id="{{ $inputId }}-hint" class="text-[12.5px] text-slate-500 leading-relaxed">
                {{ $hint }} <span class="text-slate-400">·</span> JPG/PNG/WebP/HEIC, maks. {{ $maxMb }} MB (otomatis WebP &amp; bebas EXIF).
            </p>

            <div x-show="converting" x-cloak role="status" class="flex items-center gap-2 rounded-full border border-white/80 bg-navy-50/80 px-3.5 py-1.5 text-[12.5px] font-medium text-navy-900 backdrop-blur-md">
                <svg class="h-3.5 w-3.5 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" class="opacity-25"/>
                    <path stroke-linecap="round" d="M21 12a9 9 0 00-9-9"/>
                </svg>
                <span>Mengonversi foto HEIC (<strong x-text="fileName"></strong>)...</span>
            </div>

            <div x-show="!converting && fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-full border border-teal-border/80 bg-teal-soft/80 px-3.5 py-1.5 text-[12.5px] text-teal-dark backdrop-blur-md">
                <span class="truncate">
                    Dipilih: <strong x-text="fileName"></strong> (<span x-text="fileSizeText"></span>)
                </span>
                <button
                    type="button"
                    @click="clearSelection()"
                    class="font-semibold text-navy-900 underline underline-offset-2 hover:text-red-700 cursor-pointer"
                >
                    Batal
                </button>
            </div>

            @if ($hasCurrentImage && $allowRemove)
                <div class="pt-0.5">
                    <input type="hidden" name="{{ $removeField }}" value="0">
                    <label for="{{ $inputId }}-remove" class="inline-flex items-center gap-2 text-[13px] font-medium text-red-700 hover:text-red-800 cursor-pointer">
                        <input
                            id="{{ $inputId }}-remove"
                            name="{{ $removeField }}"
                            type="checkbox"
                            value="1"
                            x-model="markedForRemoval"
                            @checked($removeChecked)
                            class="h-4 w-4 rounded border-red-300 text-red-600 focus:ring-red-500/25 cursor-pointer"
                        >
                        <span>Hapus gambar ini saat pengaturan disimpan</span>
                    </label>
                </div>
            @endif

            <p x-show="clientError !== ''" x-cloak role="alert" class="text-[12.5px] font-medium text-red-700" x-text="clientError"></p>

            @error($name)
                <p id="{{ $inputId }}-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-red-700 leading-snug">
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
