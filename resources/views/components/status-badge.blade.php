{{--
    Komponen badge status publikasi (Publik vs Draft, tipe konten, featured)
    serta indikator opsional kelayakan/izin publikasi (`cleared`: true|false).
    Selalu memadukan ikon/titik + teks agar aksesibel tanpa mengandalkan warna semata.
--}}
@props([
    'status' => null,
    'cleared' => null,
    'size' => 'md',
])

@php
    use App\Enums\InstagramPostType;
    use App\Enums\PublishStatus;

    $rawStatus = null;
    if ($status instanceof PublishStatus || $status instanceof InstagramPostType) {
        $rawStatus = $status->value;
    } elseif (is_string($status) && trim($status) !== '') {
        $rawStatus = strtolower(trim($status));
    }

    $statusMeta = match ($rawStatus) {
        'published', 'publik' => [
            'label' => 'Publik',
            'classes' => 'bg-success-soft text-success border-success-border',
            'dot' => 'bg-success',
        ],
        'draft' => [
            'label' => 'Draft',
            'classes' => 'bg-warning-soft text-warning border-warning-border',
            'dot' => 'bg-gold',
        ],
        'featured', 'unggulan' => [
            'label' => 'Unggulan',
            'classes' => 'bg-gold-soft text-gold-dark border-gold/35',
            'dot' => 'bg-gold-dark',
        ],
        'post' => [
            'label' => 'Post',
            'classes' => 'bg-navy-50 text-navy-800 border-navy-100',
            'dot' => 'bg-navy-700',
        ],
        'carousel' => [
            'label' => 'Carousel',
            'classes' => 'bg-teal-soft text-teal-dark border-teal-border',
            'dot' => 'bg-teal',
        ],
        'reels' => [
            'label' => 'Reels',
            'classes' => 'bg-gold-soft text-gold-dark border-gold/35',
            'dot' => 'bg-gold-dark',
        ],
        default => $rawStatus !== null ? [
            'label' => ucfirst($rawStatus),
            'classes' => 'bg-warm-stone text-ink-700 border-hairline',
            'dot' => 'bg-ink-muted',
        ] : null,
    };

    $hasCleared = $cleared !== null;
    $isCleared = $hasCleared ? filter_var($cleared, FILTER_VALIDATE_BOOLEAN) : false;

    $sizeClasses = $size === 'sm'
        ? 'px-2 py-0.5 text-[13px] gap-1.5'
        : 'px-2.5 py-1 text-[13px] gap-1.5';

    $customLabel = trim((string) $slot);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5']) }}>
    @if ($statusMeta !== null || $customLabel !== '')
        <span class="inline-flex items-center rounded-full border font-medium leading-tight whitespace-nowrap {{ $sizeClasses }} {{ $statusMeta['classes'] ?? 'bg-warm-stone text-ink-700 border-hairline' }}">
            <span class="h-1.5 w-1.5 rounded-full shrink-0 {{ $statusMeta['dot'] ?? 'bg-ink-muted' }}" aria-hidden="true"></span>
            <span>{{ $customLabel !== '' ? $customLabel : $statusMeta['label'] }}</span>
        </span>
    @endif

    @if ($hasCleared)
        @if ($isCleared)
            <span class="inline-flex items-center rounded-full border font-medium leading-tight whitespace-nowrap {{ $sizeClasses }} bg-teal-soft text-teal-dark border-teal-border">
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                </svg>
                <span>Izin Terverifikasi</span>
            </span>
        @else
            <span class="inline-flex items-center rounded-full border font-medium leading-tight whitespace-nowrap {{ $sizeClasses }} bg-danger-soft text-danger border-danger-border">
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v4m0 3h.01"/>
                </svg>
                <span>Belum Izin Tayang</span>
            </span>
        @endif
    @endif
</span>
