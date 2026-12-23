@props(['wordmark' => true, 'size' => 'size-8'])
{{-- Angkat mark: an "A" whose crossbar is a loaded barbell. Same geometry as public/favicon.svg. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <svg viewBox="0 0 48 48" class="{{ $size }} shrink-0" aria-hidden="true">
        <rect width="48" height="48" rx="12" fill="var(--app-primary)"/>
        <path d="M14.5 38.5 24 10.5l9.5 28" fill="none" stroke="#fff" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/>
        <g fill="#fff" class="logo-bar">
            <rect x="7" y="25" width="34" height="3.5" rx="1.75"/>
            <rect x="4.5" y="19.5" width="4.5" height="14.5" rx="2.25"/><rect x="10" y="21.75" width="3.5" height="10" rx="1.75"/>
            <rect x="39" y="19.5" width="4.5" height="14.5" rx="2.25"/><rect x="34.5" y="21.75" width="3.5" height="10" rx="1.75"/>
        </g>
    </svg>
    @if ($wordmark)<span class="text-lg font-semibold tracking-tight">Angkat</span>@else<span class="sr-only">Angkat</span>@endif
</span>
