{{-- Alphabetical list. $picking = render checkboxes and call pick() instead of linking. --}}
<template x-if="loading && !items.length">
    <div class="list-group" aria-busy="true" aria-label="{{ __('Memuat') }}">
        @for ($i = 0; $i < 6; $i++)
            <div class="flex animate-pulse items-center gap-3 px-4 py-3">
                <div class="size-12 rounded-[10px] bg-field"></div>
                <div class="flex-1 space-y-2"><div class="h-3.5 w-2/3 rounded bg-field"></div><div class="h-3 w-1/3 rounded bg-field"></div></div>
            </div>
        @endfor
    </div>
</template>
<template x-if="error">
    <div class="card p-6 text-center text-sm text-muted" role="alert">{{ __('Gagal memuat. Periksa koneksi lalu coba lagi.') }}
        <button class="btn-secondary btn-sm mx-auto mt-3 flex" @click="load()">{{ __('Coba lagi') }}</button></div>
</template>
<template x-if="!loading && !error && !items.length">
    <div class="card p-8 text-center text-sm text-muted" role="status">{{ __('Tidak ada gerakan yang cocok.') }}</div>
</template>
<template x-for="group in groups" :key="group.letter">
    <section class="mb-4">
        <h2 class="sticky top-0 z-10 flex items-center gap-1.5 bg-surface px-1 py-1.5 text-[13px] font-medium text-muted">
            <x-icon name="history" class="size-4 text-primary-ink" x-show="group.recent" /><span x-text="group.letter"></span>
        </h2>
        <ul class="list-group">
            <template x-for="item in group.items" :key="item.id">
                <li>
                    @if ($picking ?? false)
                        <button type="button" class="list-row py-2.5" :class="isSelected(item) && 'bg-primary-soft'" @click="pick(item)" :aria-pressed="isSelected(item)">
                    @else
                        <a :href="'/exercises/' + item.id" class="list-row py-2.5">
                    @endif
                        <div class="relative size-12 shrink-0 overflow-hidden rounded-[10px] bg-white ring-1 ring-line">
                            <img x-show="item.image" :src="item.image" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                            <x-icon name="dumbbell" class="absolute inset-0 m-auto size-5 text-muted" x-show="!item.image" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[15px] font-medium" x-text="item.name"></p>
                            <p class="mt-0.5 truncate text-[13px] text-muted">
                                <span x-show="item.is_custom" class="text-primary-ink">{{ __('Custom') }} · </span><span x-text="item.muscles.join(', ')"></span>
                            </p>
                        </div>
                    @if ($picking ?? false)
                            <span class="flex size-[22px] shrink-0 items-center justify-center rounded-full ring-[1.5px] transition-colors" :class="isSelected(item) ? 'bg-primary text-white ring-primary' : 'ring-line'" aria-hidden="true">
                                <x-icon name="check" class="size-3.5" :stroke="3" x-show="isSelected(item)" />
                            </span>
                        </button>
                    @else
                            <x-icon name="chevron-right" class="size-4 shrink-0 text-muted" />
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
