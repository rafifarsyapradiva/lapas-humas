{{--
    Komponen status publikasi yang tenang dan ringkas (Publik vs Draft, tipe konten, featured)
    serta indikator opsional kelayakan/izin publikasi (`cleared`: true|false).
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
            'classes' => 'bg-emerald-600/10 text-emerald-800',
        ],
        'draft' => [
            'label' => 'Draft',
            'classes' => 'bg-amber-600/10 text-amber-900',
        ],
        'featured', 'unggulan' => [
            'label' => 'Unggulan',
            'classes' => 'bg-gold/15 text-gold-dark',
        ],
        'post' => [
            'label' => 'Post',
            'classes' => 'bg-navy-900/[0.07] text-navy-900',
        ],
        'carousel' => [
            'label' => 'Carousel',
            'classes' => 'bg-teal/10 text-teal-dark',
        ],
        'reels' => [
            'label' => 'Reels',
            'classes' => 'bg-gold/15 text-gold-dark',
        ],
        default => $rawStatus !== null ? [
            'label' => ucfirst($rawStatus),
            'classes' => 'bg-slate-500/10 text-slate-700',
        ] : null,
    };

    $hasCleared = $cleared !== null;
    $isCleared = $hasCleared ? filter_var($cleared, FILTER_VALIDATE_BOOLEAN) : false;

    $sizeClasses = $size === 'sm'
        ? 'px-2 py-0.5 text-[11.5px]'
        : 'px-2.5 py-0.5 text-[12.5px]';

    $isStacked = filter_var($attributes->get('stacked', false), FILTER_VALIDATE_BOOLEAN);
    $wrapperLayout = $isStacked ? 'inline-flex flex-col items-start gap-1' : 'inline-flex flex-wrap items-center gap-1.5';

    $customLabel = trim((string) $slot);
@endphp

<span {{ $attributes->except('stacked')->merge(['class' => $wrapperLayout]) }}>
    @if ($statusMeta !== null || $customLabel !== '')
        <span class="inline-flex items-center rounded-[6px] font-medium leading-tight whitespace-nowrap {{ $sizeClasses }} {{ $statusMeta['classes'] ?? 'bg-slate-500/10 text-slate-700' }}">
            {{ $customLabel !== '' ? $customLabel : $statusMeta['label'] }}
        </span>
    @endif

    @if ($hasCleared)
        @if ($isCleared)
            <span class="inline-flex items-center rounded-[6px] font-medium leading-tight whitespace-nowrap {{ $sizeClasses }} bg-teal/10 text-teal-dark">
                Izin Terverifikasi
            </span>
        @else
            <span class="inline-flex items-center rounded-[6px] font-medium leading-tight whitespace-nowrap {{ $sizeClasses }} bg-red-600/10 text-red-700">
                Belum Izin Tayang
            </span>
        @endif
    @endif
</span>
