{{-- Search + filter row; expects an exerciseBrowser Alpine scope. --}}
<div class="mb-3 flex gap-2">
    <div class="relative flex-1">
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-muted" />
        <input x-ref="search" x-model="q" type="search" class="input h-11 pl-10" placeholder="{{ __('Cari gerakan…') }}" aria-label="{{ __('Cari gerakan') }}">
    </div>
    <button type="button" class="relative flex h-11 shrink-0 items-center gap-1.5 rounded-xl bg-field px-3.5 text-sm font-medium" :class="activeFilters && 'text-primary-ink'" @click="filterOpen = true" :aria-label="@js(__('Filter'))">
        <x-icon name="filter" class="size-[18px]" /> {{ __('Filter') }}
        <span x-show="activeFilters" x-cloak class="flex size-5 items-center justify-center rounded-full bg-primary text-[11px] text-white" x-text="activeFilters"></span>
    </button>
</div>
<div class="no-scrollbar -mx-4 mb-3 flex gap-2 overflow-x-auto px-4">
    <button type="button" class="chip" :class="!filter.muscle && 'chip-active'" :aria-pressed="!filter.muscle" @click="filter.muscle = ''">{{ __('Semua') }}</button>
    @foreach ($filters['muscle']->take(8) as $option)
        <button type="button" class="chip" :class="filter.muscle === @js($option['value']) && 'chip-active'" :aria-pressed="filter.muscle === @js($option['value'])"
                @click="filter.muscle = filter.muscle === @js($option['value']) ? '' : @js($option['value'])">{{ $option['label'] }}</button>
    @endforeach
</div>
<p class="mb-2 px-1 text-[13px] text-muted" aria-live="polite"><span x-text="count"></span> {{ __('gerakan') }}</p>
