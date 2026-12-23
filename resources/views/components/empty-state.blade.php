@props(['icon' => 'sparkle', 'title', 'text' => null])
<div class="card flex flex-col items-center px-6 py-10 text-center">
    <div class="mb-4 flex size-16 items-center justify-center rounded-2xl bg-primary-soft text-primary"><x-icon :name="$icon" class="size-8" /></div>
    <h2 class="text-lg font-bold">{{ $title }}</h2>
    @if ($text)<p class="mt-1 text-sm text-muted">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-5 w-full">{{ $slot }}</div>@endif
</div>
