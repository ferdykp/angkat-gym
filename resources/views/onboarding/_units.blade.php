{{-- kg/lbs or cm/ft segmented switch bound to a.{$field}. --}}
<div class="segmented w-28 text-[13px]" role="radiogroup" aria-label="{{ __('Satuan') }}">
    @foreach ($options as $value)
        <button type="button" role="radio" class="seg h-8" :class="a.{{ $field }} === '{{ $value }}' && 'seg-active'" :aria-checked="a.{{ $field }} === '{{ $value }}'" @click="a.{{ $field }} = '{{ $value }}'">{{ $value }}</button>
    @endforeach
</div>
