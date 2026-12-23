@props(['wordmark' => true, 'size' => 'size-9'])
{{-- Angkat mark: a lowercase "a" made of a weight plate and a bar, leaning forward. Same geometry as public/favicon.svg. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg viewBox="0 0 48 48" class="{{ $size }} shrink-0" aria-hidden="true">
        <rect width="48" height="48" rx="13" fill="#0E0E0F"/>
        <g transform="skewX(-9) translate(5.5 -0.5)" fill="#FF5A1F">
            <g class="logo-plate"><circle cx="20.5" cy="27" r="9.75" fill="none" stroke="#FF5A1F" stroke-width="7"/><circle cx="20.5" cy="27" r="2.2"/></g>
            <rect x="30.25" y="12.5" width="7" height="25.25" rx="3.5"/>
        </g>
    </svg>
    @if ($wordmark)<span class="display text-[26px] leading-none normal-case">angkat</span>@else<span class="sr-only">Angkat</span>@endif
</span>
