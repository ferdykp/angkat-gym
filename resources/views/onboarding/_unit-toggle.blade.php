<div class="mx-auto mb-6 grid w-40 grid-cols-2 rounded-xl bg-field p-1 text-sm font-semibold">
    @foreach ($options as $value)
        <button type="button" class="rounded-lg py-1.5 transition" :class="a.{{ $field }} === '{{ $value }}' ? 'bg-card shadow-sm text-primary' : 'text-muted'" @click="a.{{ $field }} = '{{ $value }}'">{{ $value }}</button>
    @endforeach
</div>
