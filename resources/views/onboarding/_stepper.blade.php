{{-- Number stepper. $field = bump() key, $display = Alpine text expr, $input = optional statement using `v` (editable when set). --}}
<div class="flex items-center gap-3">
    <button type="button" class="icon-btn size-12 shrink-0 bg-field" @click="bump('{{ $field }}', -1)" aria-label="{{ __('Kurangi') }} {{ $label }}"><x-icon name="minus" class="size-5" /></button>
    <div class="min-w-0 flex-1 text-center">
        @isset($input)
            <input type="number" inputmode="decimal" class="w-full bg-transparent text-center text-[44px] leading-none font-semibold tabular-nums outline-none focus:text-primary-ink"
                   :value="{{ $display }}" @change="const v = $event.target.value; {{ $input }}; $event.target.value = {{ $display }}" aria-label="{{ $label }}">
        @else
            <p class="text-[44px] leading-none font-semibold tabular-nums" x-text="{{ $display }}" aria-live="polite"></p>
        @endisset
        @isset($unit)<p class="mt-1 text-sm text-muted" x-text="{{ $unit }}"></p>@endisset
    </div>
    <button type="button" class="icon-btn size-12 shrink-0 bg-field" @click="bump('{{ $field }}', 1)" aria-label="{{ __('Tambah') }} {{ $label }}"><x-icon name="plus" class="size-5" /></button>
</div>
