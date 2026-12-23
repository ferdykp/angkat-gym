{{-- Filter sheet body; expects an exerciseBrowser Alpine scope. --}}
<x-sheet show="filterOpen" :title="__('Filter')">
    @foreach (['muscle' => __('Muscle'), 'equipment' => __('Equipment'), 'mechanic' => __('Mechanic'), 'source' => __('Source')] as $key => $label)
        <h3 class="section-title mt-5">{{ $label }}</h3>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="chip" :class="!filter.{{ $key }} && 'chip-on'" @click="filter.{{ $key }} = ''">{{ __('All') }}</button>
            @foreach ($filters[$key] as $option)
                <button type="button" class="chip" :class="filter.{{ $key }} === @js($option['value']) && 'chip-on'" :aria-pressed="filter.{{ $key }} === @js($option['value'])"
                        @click="filter.{{ $key }} = filter.{{ $key }} === @js($option['value']) ? '' : @js($option['value'])">{{ $option['label'] }}</button>
            @endforeach
        </div>
    @endforeach
    <div class="sticky bottom-0 -mx-5 mt-6 flex gap-2 border-t border-line bg-card px-5 pt-3">
        <button type="button" class="btn-ghost flex-1" @click="resetFilters()">{{ __('Reset') }}</button>
        <button type="button" class="btn-ember flex-[2]" @click="filterOpen = false">{{ __('Show') }} <span class="tabular-nums" x-text="count"></span></button>
    </div>
</x-sheet>
