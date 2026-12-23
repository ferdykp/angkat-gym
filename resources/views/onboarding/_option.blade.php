{{-- Single/multi choice row. $icon = optional icon name, $active = Alpine expression, $click = action. --}}
<button type="button" class="choice" :class="{{ $active }} && 'choice-active'" @click="{{ $click }}" :aria-pressed="{{ $active }}">
    @isset($icon)
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl transition-colors" :class="{{ $active }} ? 'bg-primary text-white' : 'bg-field text-ink'">
            <x-icon :name="$icon" class="size-6" :duo="true" />
        </span>
    @endisset
    <span class="min-w-0 flex-1">
        <span class="block text-base font-medium">{{ $label }}</span>
        @isset($hint)<span class="mt-0.5 block text-sm text-muted">{{ $hint }}</span>@endisset
    </span>
    <span class="flex size-[22px] shrink-0 items-center justify-center rounded-full ring-[1.5px] transition-colors" :class="{{ $active }} ? 'bg-primary text-white ring-primary' : 'ring-line'" aria-hidden="true">
        <x-icon name="check" class="size-3.5" :stroke="3" x-show="{{ $active }}" />
    </span>
</button>
