{{-- Exercise results. Browse: photo grid. $picking: compact rows with a check, calling pick(). --}}
@php($picking ??= false)
<template x-if="loading && !items.length">
    <div class="{{ $picking ? 'space-y-2' : 'grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5' }}" aria-busy="true" aria-label="{{ __('Loading') }}">
        @for ($i = 0; $i < 6; $i++)
            <div class="card animate-pulse p-2"><div class="{{ $picking ? 'h-12' : 'aspect-square' }} rounded-[18px] bg-field"></div>@unless ($picking)<div class="mx-1 my-3 h-3.5 w-2/3 rounded-full bg-field"></div>@endunless</div>
        @endfor
    </div>
</template>
<template x-if="error">
    <div class="card p-6 text-center text-sm text-muted" role="alert">{{ __('Couldn\'t load. Check your connection and try again.') }}
        <button class="btn-ghost btn-sm mx-auto mt-3 flex" @click="load()">{{ __('Try again') }}</button></div>
</template>
<template x-if="!loading && !error && !items.length">
    <div class="card p-8 text-center text-[15px] text-muted" role="status">{{ __('No matching exercises.') }}</div>
</template>
<template x-for="group in groups" :key="group.letter">
    <section class="mb-5">
        <h2 class="sticky top-0 z-10 -mx-1 flex items-center gap-1.5 bg-surface px-2 py-2 font-display text-lg font-extrabold uppercase ">
            <x-icon name="history" class="size-5 text-accent" x-show="group.recent" /><span x-text="group.letter"></span>
        </h2>
        @if ($picking)
            <ul class="list-group">
                <template x-for="item in group.items" :key="item.id">
                    <li>
                        <button type="button" class="list-row py-2.5" :class="isSelected(item) && 'bg-ember/20'" @click="pick(item)" :aria-pressed="isSelected(item)">
                            <span class="relative size-12 shrink-0 overflow-hidden rounded-2xl bg-white">
                                <img x-show="item.image" :src="item.image" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[15px] font-semibold break-words" x-text="item.name"></span>
                                <span class="block text-[13px] text-muted break-words" x-text="item.muscles.join(', ')"></span>
                            </span>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full ring-2 transition-colors" :class="isSelected(item) ? 'bg-ember text-on-ember ring-ember' : 'ring-line'" aria-hidden="true">
                                <x-icon name="check" class="size-4" :stroke="3" x-show="isSelected(item)" />
                            </span>
                        </button>
                    </li>
                </template>
            </ul>
        @else
            <ul class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                <template x-for="item in group.items" :key="item.id">
                    <li>
                        <a :href="'/exercises/' + item.id" class="card block p-2 transition active:scale-[0.98]">
                            <span class="relative block aspect-square overflow-hidden rounded-[18px] bg-white">
                                <img x-show="item.image" :src="item.image" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                                <x-icon name="dumbbell" class="absolute inset-0 m-auto size-8 text-muted" x-show="!item.image" />
                                <span x-show="item.is_custom" class="kicker absolute top-2 left-2 rounded-full bg-ember px-2 py-0.5 text-[10px] text-on-ember">{{ __('Custom') }}</span>
                            </span>
                            <span class="block px-1.5 pt-2.5 pb-1.5">
                                <span class=" text-[15px] leading-tight font-semibold" x-text="item.name"></span>
                                <span class="block mt-1 text-xs text-muted break-words" x-text="item.muscles.join(', ')"></span>
                            </span>
                        </a>
                    </li>
                </template>
            </ul>
        @endif
    </section>
</template>
<div x-init="observeMore($el)" x-show="items.length > limit" class="flex justify-center py-6 text-muted" aria-hidden="true">
    <x-icon name="refresh" class="size-5 animate-spin" />
</div>
