@php
    $aspectClass = $aspectClass ?? 'aspect-editorial-card';
    $fitClass = $fitClass ?? 'object-cover';
    $previewContainerClass = $previewContainerClass ?? 'bg-warm-stone';
    $maxMb = (int) round(($maxUploadKb ?? 10240) / 1024);
    $removeChecked = filter_var(old($removeField, false), FILTER_VALIDATE_BOOLEAN);
    $hasCurrentImage = is_string($currentUrl) && trim($currentUrl) !== '';
    $allowRemove = $allowRemove ?? $hasCurrentImage;
    $inputId = 'setting-' . str_replace('_', '-', $name);
@endphp

<div
    class="rounded-md border border-hairline bg-warm-paper/45 p-4 space-y-3"
    x-data="editorialImageField(@js([
        'initialUrl' => $hasCurrentImage ? $currentUrl : '',
        'maxUploadKb' => $maxUploadKb ?? 10240,
        'removeChecked' => $removeChecked,
    ]))"
>
    <div class="flex flex-col sm:flex-row items-start gap-4">
        <div class="w-full sm:w-44 shrink-0">
            <div class="{{ $aspectClass }} w-full rounded-md overflow-hidden border border-hairline {{ $previewContainerClass }} flex items-center justify-center">
                <template x-if="activePreviewUrl !== ''">
                    <img
                        :src="activePreviewUrl"
                        alt="Pratinjau {{ $label }}"
                        class="h-full w-full {{ $fitClass }}"
                    >
                </template>
                <template x-if="activePreviewUrl === ''">
                    <div class="p-3 text-center text-ink-muted/75">
                        <svg class="mx-auto h-6 w-6 mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <circle cx="8.5" cy="10" r="1.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-4.5 4.5-2.5-2.5L3 19"/>
                        </svg>
                        <span class="block text-[12px]">Belum diunggah</span>
                    </div>
                </template>
            </div>
        </div>

        <div class="flex-1 min-w-0 w-full space-y-2.5">
            <div>
                <label for="{{ $inputId }}" class="block text-[14px] font-medium text-ink-900 mb-1.5">
                    {{ $label }}
                </label>

                <input
                    x-ref="fileInput"
                    id="{{ $inputId }}"
                    name="{{ $name }}"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.heic,.heif,image/jpeg,image/png,image/webp,image/heic,image/heif"
                    @change="onFileChange($event)"
                    :disabled="converting"
                    @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $inputId }}-hint {{ $inputId }}-error" @else aria-describedby="{{ $inputId }}-hint" @endif
                    class="block w-full text-[13px] text-ink-700 file:mr-3 file:min-h-[40px] file:rounded-md file:border file:border-hairline file:bg-surface file:px-3.5 file:py-1.5 file:text-[13px] file:font-medium file:text-navy-900 hover:file:bg-warm-stone file:cursor-pointer cursor-pointer rounded-md border border-hairline bg-surface p-1.5"
                >

                <p id="{{ $inputId }}-hint" class="mt-1.5 text-[12px] text-ink-muted leading-snug">
                    {{ $hint }} (JPG/PNG/WebP/HEIC · Maks. {{ $maxMb }} MB · Auto WebP &amp; bebas EXIF).
                </p>
            </div>

            <div x-show="converting" x-cloak role="status" class="flex items-center gap-2 rounded-md border border-navy-100 bg-navy-50 px-3 py-1.5 text-[12px] font-medium text-navy-900">
                <svg class="h-3.5 w-3.5 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" class="opacity-25"/>
                    <path stroke-linecap="round" d="M21 12a9 9 0 00-9-9"/>
                </svg>
                <span>Mengonversi foto HEIC (<strong x-text="fileName"></strong>)...</span>
            </div>

            <div x-show="!converting && fileName !== ''" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-teal-border bg-teal-soft/60 px-3 py-1.5 text-[12px] text-teal-dark">
                <span class="truncate">
                    Dipilih: <strong x-text="fileName"></strong> (<span x-text="fileSizeText"></span>)
                </span>
                <button
                    type="button"
                    @click="clearSelection()"
                    class="font-medium text-navy-900 underline underline-offset-2 hover:text-danger cursor-pointer"
                >
                    Batal
                </button>
            </div>

            @if ($hasCurrentImage && $allowRemove)
                <div class="pt-0.5">
                    <input type="hidden" name="{{ $removeField }}" value="0">
                    <label for="{{ $inputId }}-remove" class="inline-flex items-center gap-2 text-[13px] font-medium text-danger cursor-pointer">
                        <input
                            id="{{ $inputId }}-remove"
                            name="{{ $removeField }}"
                            type="checkbox"
                            value="1"
                            x-model="markedForRemoval"
                            @checked($removeChecked)
                            class="h-4 w-4 rounded border-danger-border text-danger focus:ring-danger/30 cursor-pointer"
                        >
                        <span>Hapus gambar ini saat pengaturan disimpan</span>
                    </label>
                </div>
            @endif

            <p x-show="clientError !== ''" x-cloak role="alert" class="text-[12px] font-medium text-danger" x-text="clientError"></p>

            @error($name)
                <p id="{{ $inputId }}-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-danger leading-snug">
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
