@props(['name', 'label', 'type' => 'text', 'bag' => 'default'])
@php($password = $type === 'password')
<div @if ($password) x-data="{ show: false }" @endif>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
               @if ($password) :type="show ? 'text' : 'password'" @endif
               @if (! $password) value="{{ old($name, $attributes->get('value')) }}" @endif
               @error($name, $bag) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
               {{ $attributes->except('value')->merge(['class' => 'input'.($password ? ' pr-12' : '')]) }}>
        @if ($password)
            <button type="button" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-muted hover:text-ink" @click="show = !show"
                    :aria-label="show ? @js(__('Sembunyikan password')) : @js(__('Tampilkan password'))" :aria-pressed="show">
                <x-icon name="eye" class="size-5" x-show="!show" />
                <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
            </button>
        @endif
    </div>
    @error($name, $bag)
        <p id="{{ $name }}-error" class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
