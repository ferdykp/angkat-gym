{{-- Alphabetical list. $picking = render checkboxes and call pick() instead of linking. --}}
<template x-if="loading && !items.length">
    <div class="space-y-2" aria-busy="true">
        @for ($i = 0; $i < 6; $i++)
            <div class="card flex animate-pulse items-center gap-3 p-3">
                <div class="size-14 rounded-2xl bg-field"></div>
                <div class="flex-1 space-y-2"><div class="h-3.5 w-2/3 rounded bg-field"></div><div class="h-3 w-1/3 rounded bg-field"></div></div>
            </div>
        @endfor
    </div>
</template>
<template x-if="error">
    <p class="card p-6 text-center text-sm text-muted">{{ __('Gagal memuat. Periksa koneksi lalu coba lagi.') }}
        <button class="mt-3 block w-full font-semibold text-primary" @click="load()">{{ __('Coba lagi') }}</button></p>
</template>
<template x-if="!loading && !error && !items.length">
    <div class="card p-8 text-center text-muted">{{ __('Tidak ada gerakan yang cocok.') }}</div>
</template>
<template x-for="group in groups" :key="group.letter">
    <section class="mb-2">
        <h2 class="sticky top-0 z-10 -mx-1 bg-surface/85 px-2 py-2 text-[12px] font-bold tracking-[0.14em] text-primary uppercase backdrop-blur-md" x-text="group.letter"></h2>
        <ul class="card divide-y divide-line overflow-hidden">
            <template x-for="item in group.items" :key="item.id">
                <li>
                    @if ($picking ?? false)
                        <button type="button" class="flex w-full items-center gap-3 p-3 text-left transition active:bg-field" :class="isSelected(item) && 'bg-primary-soft'" @click="pick(item)" :aria-pressed="isSelected(item)">
                    @else
                        <a :href="'/exercises/' + item.id" class="flex items-center gap-3 p-3 transition active:bg-field">
                    @endif
                        <div class="relative size-14 shrink-0 overflow-hidden rounded-2xl bg-white ring-1 ring-line">
                            <img x-show="item.image" :src="item.image" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                            <x-icon name="dumbbell" class="absolute inset-0 m-auto size-6 text-muted" x-show="!item.image" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[15px] font-semibold" x-text="item.name"></p>
                            <p class="mt-0.5 truncate text-[13px] text-muted">
                                <span x-text="item.muscles.join(', ')"></span>
                                <span x-show="item.is_custom" class="ml-1 rounded bg-primary-soft px-1.5 py-0.5 text-[10px] font-bold text-primary uppercase">{{ __('Custom') }}</span>
                            </p>
                        </div>
                    @if ($picking ?? false)
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full ring-2 transition duration-200"
                                  :class="isSelected(item) ? 'grad text-white ring-transparent scale-105' : 'ring-line'">
                                <x-icon name="check" class="size-4" x-show="isSelected(item)" />
                            </span>
                        </button>
                    @else
                            <x-icon name="chevron-right" class="size-4 text-muted/70" />
                        </a>
                    @endif
                </li>
            </template>
        </ul>
    </section>
</template>
<div x-init="observeMore($el)" x-show="items.length > limit" class="flex justify-center py-6 text-muted" aria-hidden="true">
    <x-icon name="refresh" class="size-5 animate-spin" />
</div>
