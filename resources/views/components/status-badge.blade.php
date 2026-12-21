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
            'classes' => 'bg-emerald-50/85 text-emerald-800 ring-1 ring-inset ring-emerald-600/20 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]',
            'dot' => 'bg-emerald-500',
        ],
        'draft' => [
            'label' => 'Draft',
            'classes' => 'bg-amber-50/85 text-amber-900 ring-1 ring-inset ring-amber-600/22 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]',
            'dot' => 'bg-amber-500',
        ],
        'featured', 'unggulan' => [
            'label' => 'Unggulan',
            'classes' => 'bg-gold-soft/90 text-gold-dark ring-1 ring-inset ring-gold/30 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]',
            'dot' => 'bg-gold',
        ],
        'post' => [
            'label' => 'Post',
            'classes' => 'bg-navy-50/85 text-navy-900 ring-1 ring-inset ring-navy-900/12 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]',
            'dot' => null,
        ],
        'carousel' => [
            'label' => 'Carousel',
            'classes' => 'bg-teal-soft/90 text-teal-dark ring-1 ring-inset ring-teal/22 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]',
            'dot' => null,
        ],
        'reels' => [
            'label' => 'Reels',
            'classes' => 'bg-gold-soft/90 text-gold-dark ring-1 ring-inset ring-gold/28 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]',
            'dot' => null,
        ],
        default => $rawStatus !== null ? [
            'label' => ucfirst($rawStatus),
            'classes' => 'bg-white/75 text-slate-700 ring-1 ring-inset ring-slate-500/15 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]',
            'dot' => null,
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
        <span class="inline-flex items-center gap-1.5 rounded-full font-medium leading-tight whitespace-nowrap {{ $sizeClasses }} {{ $statusMeta['classes'] ?? 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/15' }}">
            @if (! empty($statusMeta['dot']))
                <span class="h-1.5 w-1.5 rounded-full shrink-0 {{ $statusMeta['dot'] }}" aria-hidden="true"></span>
            @endif
            <span>{{ $customLabel !== '' ? $customLabel : $statusMeta['label'] }}</span>
        </span>
    @endif

    @if ($hasCleared)
        @if ($isCleared)
            <span class="inline-flex items-center gap-1 text-[11.5px] font-medium leading-tight whitespace-nowrap text-teal-dark {{ $isStacked ? 'pl-0.5' : 'px-2 py-0.5 rounded-full bg-teal-soft ring-1 ring-inset ring-teal/20' }}">
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Izin Terverifikasi</span>
            </span>
        @else
            <span class="inline-flex items-center gap-1 text-[11.5px] font-medium leading-tight whitespace-nowrap text-red-700 {{ $isStacked ? 'pl-0.5' : 'px-2 py-0.5 rounded-full bg-red-50 ring-1 ring-inset ring-red-600/20' }}">
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/>
                </svg>
                <span>Belum Izin Tayang</span>
            </span>
        @endif
    @endif
</span>
