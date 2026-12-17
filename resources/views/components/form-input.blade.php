{{--
    Input form standar dengan label eksplisit, pengisian ulang `old()` aman,
    petunjuk opsional (`hint`), serta pesan error validasi otomatis dengan ARIA lengkap.
--}}
@props([
    'name',
    'label' => null,
    'id' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'errorBag' => 'default',
    'error' => null,
])

@php
    $dotName = trim(preg_replace('/\[([^\]]*)\]/', '.$1', (string) $name), '.');
    $inputId = $id ?: preg_replace('/[^a-zA-Z0-9_-]+/', '-', $dotName);
    $isRequired = filter_var($required, FILTER_VALIDATE_BOOLEAN);

    $errorMessage = $error;
    if ($errorMessage === null && isset($errors)) {
        $bag = $errorBag === 'default' ? $errors : $errors->getBag($errorBag);
        $errorMessage = $bag->first($dotName) ?: $bag->first($name);
    }

    $hasError = is_string($errorMessage) && trim($errorMessage) !== '';
    $hasHint = is_string($hint) && trim($hint) !== '';

    $describedBy = [];
    if ($hasHint) {
        $describedBy[] = "{$inputId}-hint";
    }
    if ($hasError) {
        $describedBy[] = "{$inputId}-error";
    }

    $shouldPreserveOld = ! in_array(strtolower((string) $type), ['password', 'file'], true);
    $resolvedValue = $shouldPreserveOld ? old($dotName, $value) : null;
@endphp

<div class="space-y-1.5">
    @if (is_string($label) && trim($label) !== '')
        <label for="{{ $inputId }}" class="block text-[14px] font-medium text-ink-900">
            <span>{{ $label }}</span>
            @if ($isRequired)
                <span class="text-danger ml-0.5" aria-hidden="true">*</span>
                <span class="sr-only">(wajib diisi)</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($shouldPreserveOld && $resolvedValue !== null) value="{{ $resolvedValue }}" @endif
        @if ($isRequired) required aria-required="true" @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy !== []) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
        {{ $attributes->merge([
            'class' => 'editorial-field px-3.5 py-2.5 text-base sm:text-[15px] placeholder:text-ink-muted/70',
        ]) }}
    >

    @if ($hasHint)
        <p id="{{ $inputId }}-hint" class="text-[13px] text-ink-muted leading-snug">
            {{ $hint }}
        </p>
    @endif

    @if ($hasError)
        <p id="{{ $inputId }}-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-medium text-danger leading-snug">
            <svg class="h-4 w-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01"/>
            </svg>
            <span>{{ $errorMessage }}</span>
        </p>
    @endif
</div>
