{{-- Filter sheet body; expects an exerciseBrowser Alpine scope. --}}
<x-sheet show="filterOpen" :title="__('Filter')">
    @foreach (['muscle' => __('Otot'), 'equipment' => __('Alat'), 'mechanic' => __('Mekanik'), 'source' => __('Sumber')] as $key => $label)
        <h3 class="mt-3 mb-2 text-sm font-semibold text-muted">{{ $label }}</h3>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="chip" :class="!filter.{{ $key }} && 'chip-active'" @click="filter.{{ $key }} = ''">{{ __('Semua') }}</button>
            @foreach ($filters[$key] as $option)
                <button type="button" class="chip" :class="filter.{{ $key }} === @js($option['value']) && 'chip-active'"
                        @click="filter.{{ $key }} = filter.{{ $key }} === @js($option['value']) ? '' : @js($option['value'])">{{ $option['label'] }}</button>
            @endforeach
        </div>
    @endforeach
    <div class="sticky bottom-0 mt-6 flex gap-3 bg-card pt-2">
        <button type="button" class="btn-ghost flex-1" @click="resetFilters()">{{ __('Reset') }}</button>
        <button type="button" class="btn-primary flex-[2]" @click="filterOpen = false">
            {{ __('Tampilkan') }} <span x-text="count"></span>
        </button>
    </div>
</x-sheet>
