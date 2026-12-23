@props(['show', 'title' => null, 'close' => null])
@php($close ??= $show.' = false')
{{-- Bottom sheet bound to an Alpine boolean named by $show in the parent scope. --}}
<template x-teleport="body">
    <div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="{{ $close }}">
        <div x-show="{{ $show }}" x-transition.opacity.duration.200ms class="absolute inset-0 bg-black/40" @click="{{ $close }}"></div>
        <div x-show="{{ $show }}" role="dialog" aria-modal="true" @if ($title) aria-label="{{ $title }}" @endif
             x-effect="if ({{ $show }}) $nextTick(() => $el.querySelector('button, [href], input, select, textarea')?.focus({ preventScroll: true }))"
             x-transition:enter="transition duration-300 ease-[cubic-bezier(0.2,0.8,0.2,1)]" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             {{ $attributes->merge(['class' => 'absolute inset-x-0 bottom-0 mx-auto flex max-h-[88dvh] max-w-[480px] flex-col rounded-t-[20px] bg-card pb-[env(safe-area-inset-bottom)]']) }}>
            <div class="mx-auto mt-2 h-1 w-9 shrink-0 rounded-full bg-line" aria-hidden="true"></div>
            @if ($title)
                <div class="flex shrink-0 items-center justify-between px-4 pt-2 pb-1">
                    <h2 class="text-[17px] font-semibold">{{ $title }}</h2>
                    <button type="button" class="icon-btn -mr-2" @click="{{ $close }}" aria-label="{{ __('Tutup') }}"><x-icon name="x" class="size-5" /></button>
                </div>
            @endif
            <div class="overflow-y-auto px-4 pt-1 pb-5">{{ $slot }}</div>
        </div>
    </div>
</template>
