@props(['title', 'back' => null, 'subtitle' => null, 'eyebrow' => null])
<header class="mb-5 flex items-center gap-3">
    @if ($back)
        <a href="{{ $back }}" class="icon-btn glass -ml-1 shrink-0" aria-label="{{ __('Kembali') }}"><x-icon name="chevron-left" class="size-5" /></a>
    @endif
    <div class="min-w-0 flex-1">
        @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="truncate {{ $back ? 'text-[22px]' : 'text-[30px]' }} leading-tight font-bold">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-0.5 truncate text-sm text-muted">{{ $subtitle }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="flex shrink-0 items-center gap-2">{{ $slot }}</div>@endif
</header>
