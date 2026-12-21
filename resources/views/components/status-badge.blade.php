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
            'classes' => 'bg-emerald-500/14 text-emerald-900 ring-1 ring-inset ring-emerald-600/15',
        ],
        'draft' => [
            'label' => 'Draft',
            'classes' => 'bg-amber-500/14 text-amber-900 ring-1 ring-inset ring-amber-600/15',
        ],
        'featured', 'unggulan' => [
            'label' => 'Unggulan',
            'classes' => 'bg-gold/18 text-gold-dark ring-1 ring-inset ring-gold/25',
        ],
        'post' => [
            'label' => 'Post',
            'classes' => 'bg-navy-900/[0.08] text-navy-900 ring-1 ring-inset ring-navy-900/10',
        ],
        'carousel' => [
            'label' => 'Carousel',
            'classes' => 'bg-teal/12 text-teal-dark ring-1 ring-inset ring-teal/18',
        ],
        'reels' => [
            'label' => 'Reels',
            'classes' => 'bg-gold/18 text-gold-dark ring-1 ring-inset ring-gold/25',
        ],
        default => $rawStatus !== null ? [
            'label' => ucfirst($rawStatus),
            'classes' => 'bg-slate-500/12 text-slate-700 ring-1 ring-inset ring-slate-500/15',
        ] : null,
    };

    $hasCleared = $cleared !== null;
    $isCleared = $hasCleared ? filter_var($cleared, FILTER_VALIDATE_BOOLEAN) : false;

    $sizeClasses = $size === 'sm'
        ? 'px-2.5 py-0.5 text-[11.5px]'
        : 'px-3 py-0.5 text-[12.5px]';

    $isStacked = filter_var($attributes->get('stacked', false), FILTER_VALIDATE_BOOLEAN);
    $wrapperLayout = $isStacked ? 'inline-flex flex-col items-start gap-1' : 'inline-flex flex-wrap items-center gap-1.5';

    $customLabel = trim((string) $slot);
@endphp

<span {{ $attributes->except('stacked')->merge(['class' => $wrapperLayout]) }}>
    @if ($statusMeta !== null || $customLabel !== '')
        <span class="inline-flex items-center rounded-full font-medium leading-tight whitespace-nowrap backdrop-blur-xs shadow-[inset_0_1px_0_rgba(255,255,255,0.65)] {{ $sizeClasses }} {{ $statusMeta['classes'] ?? 'bg-slate-500/12 text-slate-700' }}">
            {{ $customLabel !== '' ? $customLabel : $statusMeta['label'] }}
        </span>
    @endif

    @if ($hasCleared)
        @if ($isCleared)
            <span class="inline-flex items-center rounded-full font-medium leading-tight whitespace-nowrap backdrop-blur-xs shadow-[inset_0_1px_0_rgba(255,255,255,0.65)] {{ $sizeClasses }} bg-teal/12 text-teal-dark ring-1 ring-inset ring-teal/18">
                Izin Terverifikasi
            </span>
        @else
            <span class="inline-flex items-center rounded-full font-medium leading-tight whitespace-nowrap backdrop-blur-xs shadow-[inset_0_1px_0_rgba(255,255,255,0.65)] {{ $sizeClasses }} bg-red-500/12 text-red-800 ring-1 ring-inset ring-red-600/18">
                Belum Izin Tayang
            </span>
        @endif
    @endif
</span>
