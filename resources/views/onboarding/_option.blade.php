{{-- Single/multi choice row. $icon = optional icon name, $active = Alpine expression, $click = action. --}}
<button type="button" class="choice" :class="{{ $active }} && 'choice-on'" @click="{{ $click }}" :aria-pressed="{{ $active }}">
    @isset($icon)
        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl transition-colors" :class="{{ $active }} ? 'bg-ember text-on-ember' : 'bg-field text-ink'">
            <x-icon :name="$icon" class="size-7" :duo="true" />
        </span>
    @endisset
    <span class="min-w-0 flex-1">
        <span class="display block text-[26px]">{{ $label }}</span>
        @isset($hint)<span class="mt-0.5 block text-sm text-muted">{{ $hint }}</span>@endisset
    </span>
    <span class="flex size-7 shrink-0 items-center justify-center rounded-full ring-2 transition-colors" :class="{{ $active }} ? 'bg-ember text-on-ember ring-ember' : 'ring-line'" aria-hidden="true">
        <x-icon name="check" class="size-4" :stroke="3" x-show="{{ $active }}" />
    </span>
</button>
