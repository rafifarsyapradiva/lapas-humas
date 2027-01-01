@props([
    'href',
    'sort' => 'desc',
    'label' => 'Tanggal',
])

@php
    $isDesc = $sort !== 'asc';
    $ariaSort = $isDesc ? 'descending' : 'ascending';
    $actionHint = $isDesc
        ? 'Terbaru ke terlama, klik untuk urutkan terlama ke terbaru'
        : 'Terlama ke terbaru, klik untuk urutkan terbaru ke terlama';
@endphp

<th scope="col" {{ $attributes->merge(['class' => 'px-3']) }} aria-sort="{{ $ariaSort }}">
    <a
        href="{{ $href }}"
        title="{{ $actionHint }}"
        class="inline-flex items-center gap-1 text-navy-900 hover:text-navy-700 transition-colors"
    >
        <span>{{ $label }}</span>
        @if ($isDesc)
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
            </svg>
        @else
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M14.77 12.79a.75.75 0 01-1.06-.02L10 8.832l-3.71 3.938a.75.75 0 11-1.08-1.04l4.25-4.5a.75.75 0 011.08 0l4.25 4.5a.75.75 0 01-.02 1.06z" clip-rule="evenodd"/>
            </svg>
        @endif
        <span class="sr-only">({{ $actionHint }})</span>
    </a>
</th>
