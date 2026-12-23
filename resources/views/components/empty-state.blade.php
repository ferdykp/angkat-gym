@props(['icon' => 'sparkle', 'title', 'text' => null])
<div class="card relative flex flex-col items-center overflow-hidden px-6 py-10 text-center">
    <div class="pointer-events-none absolute -top-16 h-40 w-40 rounded-full bg-primary/20 blur-3xl"></div>
    <div class="grad relative mb-4 flex size-16 items-center justify-center rounded-[20px] text-white shadow-[var(--app-glow)]"><x-icon :name="$icon" class="size-8" /></div>
    <h2 class="relative text-lg font-bold">{{ $title }}</h2>
    @if ($text)<p class="relative mt-1 max-w-xs text-sm text-muted">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="relative mt-6 w-full">{{ $slot }}</div>@endif
</div>
