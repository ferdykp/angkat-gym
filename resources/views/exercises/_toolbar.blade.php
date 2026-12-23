{{-- Search input + filter chip row; expects an exerciseBrowser Alpine scope. --}}
<div x-show="searchOpen || mode === 'pick'" x-transition.opacity class="mb-3">
    <div class="relative">
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-muted" />
        <input x-ref="search" x-model="q" type="search" class="input pl-11" placeholder="{{ __('Cari gerakan…') }}" aria-label="{{ __('Cari gerakan') }}">
    </div>
</div>
<div class="no-scrollbar -mx-4 mb-2 flex gap-2 overflow-x-auto px-4 pb-1">
    <button type="button" class="chip shrink-0" :class="!activeFilters && 'chip-active'" @click="filterOpen = true">
        <x-icon name="filter" class="size-4" />
        <span x-text="activeFilters ? @js(__('Filter')) + ' (' + activeFilters + ')' : @js(__('Semua'))"></span>
        <span class="opacity-70">(<span x-text="count"></span>)</span>
    </button>
    @foreach ($filters['muscle']->take(8) as $option)
        <button type="button" class="chip shrink-0" :class="filter.muscle === @js($option['value']) && 'chip-active'"
                @click="filter.muscle = filter.muscle === @js($option['value']) ? '' : @js($option['value'])">{{ $option['label'] }}</button>
    @endforeach
</div>
