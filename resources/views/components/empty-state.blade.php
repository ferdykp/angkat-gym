@props(['icon' => 'sparkle', 'title', 'text' => null])
<div class="card px-6 py-10 text-center" role="status">
    <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-primary-soft text-primary-ink"><x-icon :name="$icon" class="size-7" :duo="true" /></span>
    <h2 class="mt-4 text-base font-semibold">{{ $title }}</h2>
    @if ($text)<p class="mx-auto mt-1 max-w-xs text-sm text-muted">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
