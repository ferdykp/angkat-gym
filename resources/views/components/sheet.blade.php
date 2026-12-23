@props(['show', 'title' => null, 'close' => null])
@php($close ??= $show.' = false')
{{-- Bottom sheet bound to an Alpine boolean named by $show in the parent scope. --}}
<template x-teleport="body">
    <div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="{{ $close }}">
        <div x-show="{{ $show }}" x-transition.opacity.duration.250ms class="absolute inset-0 bg-black/50 backdrop-blur-[2px]" @click="{{ $close }}"></div>
        <div x-show="{{ $show }}" role="dialog" aria-modal="true"
             x-transition:enter="transition duration-[380ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             {{ $attributes->merge(['class' => 'absolute inset-x-0 bottom-0 mx-auto flex max-h-[88dvh] max-w-[480px] flex-col rounded-t-[28px] bg-elevated pb-[env(safe-area-inset-bottom)] shadow-2xl ring-1 ring-white/5']) }}>
            <div class="mx-auto mt-2.5 h-1.5 w-11 shrink-0 rounded-full bg-line"></div>
            @if ($title)
                <div class="flex shrink-0 items-center justify-between px-5 pt-3 pb-2">
                    <h2 class="text-lg font-bold">{{ $title }}</h2>
                    <button type="button" class="icon-btn -mr-2 bg-field" @click="{{ $close }}" aria-label="{{ __('Tutup') }}"><x-icon name="x" class="size-5" /></button>
                </div>
            @endif
            <div class="overflow-y-auto px-5 pt-1 pb-6">{{ $slot }}</div>
        </div>
    </div>
</template>
