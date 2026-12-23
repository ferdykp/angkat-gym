@props(['show', 'title' => null, 'close' => null])
@php($close ??= $show.' = false')
{{-- Bottom sheet bound to an Alpine boolean named by $show in the parent scope. --}}
<template x-teleport="body">
    <div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="{{ $close }}">
        <div x-show="{{ $show }}" x-transition.opacity.duration.200ms class="absolute inset-0 bg-black/60 backdrop-blur-[2px]" @click="{{ $close }}"></div>
        <div x-show="{{ $show }}" role="dialog" aria-modal="true" @if ($title) aria-label="{{ $title }}" @endif
             x-trap.noscroll="{{ $show }}"
             x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             {{ $attributes->merge(['class' => 'absolute inset-x-0 bottom-0 mx-auto flex max-h-[90dvh] max-w-[480px] flex-col md:max-w-xl rounded-t-[32px] bg-card pb-[env(safe-area-inset-bottom)]']) }}>
            <div class="mx-auto mt-2.5 h-1.5 w-10 shrink-0 rounded-full bg-line" aria-hidden="true"></div>
            @if ($title)
                <div class="flex shrink-0 items-center justify-between gap-3 px-5 pt-3 pb-2">
                    <h2 class="display text-[28px]">{{ $title }}</h2>
                    <button type="button" class="icon-btn -mr-1 shrink-0 bg-field" @click="{{ $close }}" aria-label="{{ __('Close') }}"><x-icon name="x" class="size-5" :stroke="2.2" /></button>
                </div>
            @endif
            <div class="overflow-y-auto px-5 pt-2 pb-6">{{ $slot }}</div>
        </div>
    </div>
</template>
