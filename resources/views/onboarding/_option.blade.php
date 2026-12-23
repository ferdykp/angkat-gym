{{-- Single/multi choice card. $model = Alpine expression for selected test, $click = action. --}}
<button type="button" class="option-card" :class="{{ $active }} && 'option-card-active'" @click="{{ $click }}" :aria-pressed="{{ $active }}">
    @isset($icon)<span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-field text-2xl">{{ $icon }}</span>@endisset
    <span class="min-w-0 flex-1">
        <span class="block font-semibold">{{ $label }}</span>
        @isset($hint)<span class="block text-sm text-muted">{{ $hint }}</span>@endisset
    </span>
    <span class="flex size-6 shrink-0 items-center justify-center rounded-full border-2 transition" :class="{{ $active }} ? 'border-primary bg-primary text-white' : 'border-line'">
        <x-icon name="check" class="size-4" x-show="{{ $active }}" />
    </span>
</button>
