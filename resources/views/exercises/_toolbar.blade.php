{{-- Search + filter + muscle chips; expects an exerciseBrowser Alpine scope. --}}
<div class="mb-3 flex gap-2 md:max-w-xl">
    <div class="relative flex-1">
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted" />
        <input x-ref="search" x-model="q" type="search" class="input rounded-full pl-12" placeholder="{{ __('Search exercises…') }}" aria-label="{{ __('Search exercises') }}">
    </div>
    <button type="button" class="relative flex size-14 shrink-0 items-center justify-center rounded-full transition" :class="activeFilters ? 'bg-ink text-surface' : 'bg-field'" @click="filterOpen = true" aria-label="{{ __('Filter') }}">
        <x-icon name="filter" class="size-5" :stroke="2.2" />
        <span x-show="activeFilters" x-cloak class="num absolute -top-0.5 -right-0.5 flex size-5 items-center justify-center rounded-full bg-ember text-xs text-on-ember" x-text="activeFilters"></span>
    </button>
</div>
<div class="mb-3 flex flex-wrap gap-2">
    <button type="button" class="chip" :class="!filter.muscle && 'chip-on'" :aria-pressed="!filter.muscle" @click="filter.muscle = ''">{{ __('All') }}</button>
    @foreach ($filters['muscle']->take(10) as $option)
        <button type="button" class="chip {{ $loop->index >= 5 ? 'hidden md:inline-flex' : '' }}" :class="filter.muscle === @js($option['value']) && 'chip-on'" :aria-pressed="filter.muscle === @js($option['value'])"
                @click="filter.muscle = filter.muscle === @js($option['value']) ? '' : @js($option['value'])">{{ $option['label'] }}</button>
    @endforeach
</div>
<p class="kicker mb-1 px-1" aria-live="polite"><span class="num text-ink" x-text="count"></span> {{ __('exercises') }}</p>
