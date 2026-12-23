{{-- Ruler picker; $min/$max/$step in display units, $value + $change are Alpine expressions. --}}
<div x-data="ruler({ min: {{ $min }}, max: {{ $max }}, step: {{ $step }}, value: {{ $value }}, onChange: (v) => { {{ $change }} } })" x-effect="sync({{ $value }})" class="relative select-none">
    <div x-ref="track" @scroll.passive="onScroll()" class="no-scrollbar overflow-x-auto py-2" style="scroll-behavior: auto">
        <div class="relative h-16" :style="`width: ${width + half * 2}px`">
            <div class="absolute top-0 h-8" :style="`left: ${half}px; width: ${width + 1}px; background: repeating-linear-gradient(90deg, var(--app-muted) 0 1px, transparent 1px 10px), repeating-linear-gradient(90deg, var(--app-ink) 0 2px, transparent 2px 100px); background-size: 100% 40%, 100% 100%; background-repeat: repeat-x; background-position: 0 0, 0 0; opacity: .5`"></div>
            <template x-for="(label, idx) in labels" :key="idx">
                <span class="absolute top-9 -translate-x-1/2 text-xs text-muted tabular-nums" :style="`left: ${half + idx * 100}px`" x-text="label"></span>
            </template>
        </div>
    </div>
    <div class="pointer-events-none absolute top-1 left-1/2 h-11 w-1 -translate-x-1/2 rounded-full bg-primary"></div>
    <div class="pointer-events-none absolute inset-y-0 left-0 w-16 bg-gradient-to-r from-surface to-transparent"></div>
    <div class="pointer-events-none absolute inset-y-0 right-0 w-16 bg-gradient-to-l from-surface to-transparent"></div>
    <div class="mt-2 flex justify-center gap-4">
        <button type="button" class="icon-btn bg-card" @click="nudge(-1)" aria-label="{{ __('Kurangi') }}"><x-icon name="minus" class="size-5" /></button>
        <button type="button" class="icon-btn bg-card" @click="nudge(1)" aria-label="{{ __('Tambah') }}"><x-icon name="plus" class="size-5" /></button>
    </div>
</div>
