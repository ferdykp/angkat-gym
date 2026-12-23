@props(['show', 'title' => null, 'close' => null])
@php($close ??= $show.' = false')
{{-- Bottom sheet bound to an Alpine boolean named by $show in the parent scope. --}}
<template x-teleport="body">
    <div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="{{ $close }}">
        <div x-show="{{ $show }}" x-transition.opacity class="absolute inset-0 bg-black/40" @click="{{ $close }}"></div>
        <div x-show="{{ $show }}" role="dialog" aria-modal="true"
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             {{ $attributes->merge(['class' => 'absolute inset-x-0 bottom-0 mx-auto flex max-h-[88dvh] max-w-[480px] flex-col rounded-t-3xl bg-card pb-[env(safe-area-inset-bottom)] shadow-2xl']) }}>
            <div class="mx-auto mt-2.5 h-1.5 w-10 shrink-0 rounded-full bg-line"></div>
            @if ($title)
                <div class="flex shrink-0 items-center justify-between px-5 pt-3 pb-2">
                    <h2 class="text-lg font-bold">{{ $title }}</h2>
                    <button type="button" class="icon-btn -mr-2" @click="{{ $close }}" aria-label="{{ __('Tutup') }}"><x-icon name="x" /></button>
                </div>
            @endif
            <div class="overflow-y-auto px-5 pb-5">{{ $slot }}</div>
        </div>
    </div>
</template>
