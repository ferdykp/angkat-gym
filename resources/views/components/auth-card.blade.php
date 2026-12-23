@props(['title', 'subtitle' => null])
<div class="flex flex-1 flex-col justify-center">
    <div class="mb-8 text-center">
        <div class="mx-auto mb-5 flex size-16 items-center justify-center rounded-[22px] bg-gradient-to-br from-primary to-[#6B78F0] text-white shadow-[0_10px_30px_-10px_rgba(59,75,216,0.7)]">
            <x-icon name="dumbbell" class="size-9" />
        </div>
        <h1 class="text-[28px] font-bold">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-muted">{{ $subtitle }}</p>@endif
    </div>
    <div class="card p-6">{{ $slot }}</div>
    @isset($footer)
        <p class="mt-6 text-center text-sm text-muted">{{ $footer }}</p>
    @endisset
</div>
