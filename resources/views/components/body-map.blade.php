@props(['values' => [], 'sides' => ['front', 'back'], 'interactive' => false])
{{-- values: muscle slug => intensity 0..1. Colors are set per path via scoped CSS. --}}
@php
    $uid = 'bm-'.\Illuminate\Support\Str::random(6);
    static $svgs = [];
    foreach ($sides as $side) {
        $svgs[$side] ??= file_get_contents(resource_path("svg/body-{$side}.svg"));
    }
@endphp
<div id="{{ $uid }}" {{ $attributes->class(['body-map grid gap-2', 'interactive' => $interactive, 'grid-cols-2' => count($sides) > 1]) }}>
    <style>
        @foreach ($values as $slug => $v)
            @if ($v > 0)
                #{{ $uid }} #muscle-{{ $slug }} { fill: color-mix(in srgb, var(--color-primary) {{ (int) round(25 + 75 * min(1, $v)) }}%, var(--app-line)); }
            @endif
        @endforeach
    </style>
    @foreach ($sides as $side)
        <div class="[&>svg]:h-full [&>svg]:w-full">{!! $svgs[$side] !!}</div>
    @endforeach
</div>
