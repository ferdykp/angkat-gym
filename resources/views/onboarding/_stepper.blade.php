{{-- Number stepper. $field = bump() key, $display = Alpine text expr, $input = optional statement using `v` (editable when set). --}}
<div class="flex items-center gap-2 min-[360px]:gap-3">
    <button type="button" class="icon-btn size-12 shrink-0 bg-field min-[360px]:size-14" @click="bump('{{ $field }}', -1)" aria-label="{{ __('Decrease') }} {{ $label }}"><x-icon name="minus" class="size-6" :stroke="2.4" /></button>
    <div class="min-w-0 flex-1 text-center">
        @isset($input)
            <input type="number" inputmode="decimal" class="display w-full bg-transparent text-center text-stepper tabular-nums outline-none focus:text-accent"
                   :value="{{ $display }}" @change="const v = $event.target.value; {{ $input }}; $event.target.value = {{ $display }}" aria-label="{{ $label }}">
        @else
            <p class="display text-stepper tabular-nums" x-text="{{ $display }}" aria-live="polite"></p>
        @endisset
        @isset($unit)<p class="kicker mt-2" x-text="{{ $unit }}"></p>@endisset
    </div>
    <button type="button" class="icon-btn size-12 shrink-0 bg-field min-[360px]:size-14" @click="bump('{{ $field }}', 1)" aria-label="{{ __('Increase') }} {{ $label }}"><x-icon name="plus" class="size-6" :stroke="2.4" /></button>
</div>
