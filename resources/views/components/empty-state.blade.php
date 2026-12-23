@props(['icon' => 'sparkle', 'title', 'text' => null])
<div class="card relative overflow-hidden px-6 py-10 text-center" role="status">
    <span class="plate -top-16 -right-16 size-44 text-ink" aria-hidden="true"></span>
    <span class="relative mx-auto flex size-16 items-center justify-center rounded-full bg-ember text-on-ember"><x-icon :name="$icon" class="size-8" :duo="true" /></span>
    <h2 class="display relative mt-5 text-[28px]">{{ $title }}</h2>
    @if ($text)<p class="relative mx-auto mt-2 max-w-xs text-[15px] text-muted">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="relative mt-6">{{ $slot }}</div>@endif
</div>
