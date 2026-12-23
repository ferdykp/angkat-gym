{{-- Single/multi choice card. $icon = icon name, $active = Alpine expression, $click = action. --}}
<button type="button" class="option-card" :class="{{ $active }} && 'option-card-active'" @click="{{ $click }}" :aria-pressed="{{ $active }}">
    @isset($icon)
        <span class="tile size-12 transition duration-300" :class="{{ $active }} ? 'grad text-white shadow-[var(--app-glow)]' : 'bg-field text-ink/70'"><x-icon :name="$icon" class="size-6" /></span>
    @endisset
    <span class="min-w-0 flex-1">
        <span class="block text-[16px] font-semibold">{{ $label }}</span>
        @isset($hint)<span class="mt-0.5 block text-[13px] text-muted">{{ $hint }}</span>@endisset
    </span>
    <span class="flex size-6 shrink-0 items-center justify-center rounded-full ring-2 transition" :class="{{ $active }} ? 'grad text-white ring-transparent' : 'ring-line'">
        <x-icon name="check" class="size-4" x-show="{{ $active }}" />
    </span>
</button>
